<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    //  return redirect()->route('filament.admin.pages.dashboard');
    return redirect()->route('filament.admin.home');
});

Route::view('/member/login', 'member.login')->name('member.login');

Route::middleware('auth')->group(function () {
    //
});

// Google OAuth
Route::prefix('auth/google')->name('auth.google.')->group(function () {
    Route::get('/', [GoogleAuthController::class, 'redirect'])->name('redirect');
    Route::get('/callback', [GoogleAuthController::class, 'callback'])->name('callback');
});
