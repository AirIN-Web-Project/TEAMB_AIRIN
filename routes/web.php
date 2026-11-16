<?php

use App\Http\Controllers\Admin\RegionController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

Route::get('/', fn() => redirect()->route('login'));

// Authentication Routes (UC-01)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Admin: Region Master Data (PBI-01 to PBI-04)
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('regions', RegionController::class)->except(['show']);
    });

// Temporary Resident Landing Page after Register/Login
Route::middleware(['auth', 'role:resident'])->get('/resident/home', function () {
    return 'Resident Home - Login berhasil sebagai ' . Auth::user()->name;
})->name('resident.home');
