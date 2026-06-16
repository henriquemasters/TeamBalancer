<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    /**
     * Redireciona para a autenticação do Google.
     */
    public function redirect(Request $request): RedirectResponse
    {
        if ($request->query('source') === 'admin') {
            session(['google_login_source' => 'admin']);
        } else {
            session()->forget('google_login_source');
        }

        return Socialite::driver('google')->redirect();
    }

    /**
     * Callback do Google após autenticação.
     */
    public function callback(): RedirectResponse
    {
        $loginUrl = $this->loginUrlForGoogleSource();

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            return redirect($loginUrl)
                ->withErrors(['google' => 'Falha ao autenticar com o Google. Tente novamente.']);
        }

        $existingByGoogle = User::where('google_id', $googleUser->getId())->first();
        $existingByEmail = User::where('email', $googleUser->getEmail())->first();

        $user = $existingByGoogle ?? $existingByEmail ?? new User;

        $user->fill([
            'name' => $googleUser->getName() ?: $googleUser->getNickname() ?: 'Usuário',
            'email' => $googleUser->getEmail(),
            'google_id' => $googleUser->getId(),
            'avatar' => $googleUser->getAvatar(),
            'status' => $user->exists ? $user->status : 'pending',
        ]);

        if (! $user->email_verified_at) {
            $user->email_verified_at = now();
        }

        $user->save();

        if ($user->status !== 'approved') {
            return redirect($loginUrl)
                ->withErrors(['status' => 'Sua conta aguarda aprovação do administrador.']);
        }

        $user->ensureDefaultRole();

        Auth::login($user, true);

        $role = $user->hasRole('member') ? 'member' : 'admin';
        Cookie::queue(cookie('ff_login_role', $role, 60 * 24 * 365));

        if ($role === 'member') {
            return redirect()->intended(route('filament.admin.resources.funds.index'));
        }

        return redirect()->intended(route('filament.admin.home'));
    }

    private function loginUrlForGoogleSource(): string
    {
        if (session()->pull('google_login_source') === 'admin') {
            return route('filament.admin.auth.login');
        }

        return route('member.login');
    }
}
