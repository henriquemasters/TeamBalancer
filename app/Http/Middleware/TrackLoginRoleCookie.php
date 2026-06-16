<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class TrackLoginRoleCookie
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $user = Auth::user();

        if ($user !== null) {
            $role = method_exists($user, 'hasRole') && $user->hasRole('member')
                ? 'member'
                : 'admin';

            Cookie::queue(cookie('ff_login_role', $role, 60 * 24 * 365));
        }

        return $response;
    }
}

