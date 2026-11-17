<?php

use App\Http\Controllers\Admin\RegionController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TechnicianController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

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

// Dashboard
Route::view('dashboard', 'dashboard')->middleware('auth')->name('dashboard');

// Admin: Region Master Data (PBI-01 to PBI-04)
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('regions', RegionController::class)->except(['show']);
    });

// Technician Data Management (PBI-09 to PBI-12)
Route::middleware(['auth'])->group(function () {
    Route::livewire('technicians', 'pages::technicians.index')->name('technicians.index');
    Route::livewire('technicians/{technician}/edit', 'pages::technicians.edit')->name('technicians.edit');
    Route::get('technicians/create', [TechnicianController::class, 'create'])->name('technicians.create');
    Route::post('technicians', [TechnicianController::class, 'store'])->name('technicians.store');

    Route::redirect('admin/technicians', '/technicians')->name('admin.technicians.index');
});

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {
        Route::get('technicians/create', [TechnicianController::class, 'create'])->name('technicians.create');
        Route::post('technicians', [TechnicianController::class, 'store'])->name('technicians.store');
    });

// Temporary Resident Landing Page after Register/Login
Route::middleware(['auth', 'role:resident'])->get('/resident/home', function () {
    return 'Resident Home - Login berhasil sebagai '.Auth::user()->name;
})->name('resident.home');

if (file_exists(__DIR__.'/settings.php')) {
    require __DIR__.'/settings.php';
}
