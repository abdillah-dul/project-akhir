<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\KendaraanController;
use App\Http\Controllers\LayananServisController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\PemesananServisController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [GuestController::class, 'home'])->name('home');
Route::get('/inventory', [GuestController::class, 'inventory'])->name('inventory.index');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:6,1')
        ->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:6,1')
        ->name('register.store');
    Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])
        ->name('login.google');
    Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])
        ->name('login.google.callback');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])
        ->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])
        ->middleware('throttle:6,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])
        ->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:6,1')
        ->name('password.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'role:Admin'])->group(function () {
    Route::get('/admin', fn () => view('Admin.dashboard'))->name('admin.dashboard');

    Route::resource('pelanggan', PelangganController::class);
    Route::resource('barang', BarangController::class);
    Route::resource('kendaraan', KendaraanController::class);
    Route::resource('layanan', LayananServisController::class)
        ->parameters(['layanan' => 'layananServis'])
        ->except('show');
    Route::resource('pemesanan-servis', PemesananServisController::class)
        ->parameters(['pemesanan-servis' => 'pemesananServis'])
        ->except('show');
    Route::resource('users', UserController::class)->except('show');
});
