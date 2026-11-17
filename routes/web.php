<?php

use App\Http\Controllers\Admin\IssueCategoryController;
use App\Http\Controllers\Admin\RegionController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ReportPhotoController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

// Authentication Routes (UC-01)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

// Admin routes — protected by auth and the admin role check.
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // Issue Categories — PBI-05 (create/store), PBI-06 (index), PBI-07 (edit/update), PBI-08 (deactivate)
    Route::get('issue-categories', [IssueCategoryController::class, 'index'])
        ->name('issue-categories.index');
    Route::get('issue-categories/create', [IssueCategoryController::class, 'create'])
        ->name('issue-categories.create');
    Route::post('issue-categories', [IssueCategoryController::class, 'store'])
        ->name('issue-categories.store');
    Route::get('issue-categories/{issue_category}/edit', [IssueCategoryController::class, 'edit'])
        ->name('issue-categories.edit');
    Route::put('issue-categories/{issue_category}', [IssueCategoryController::class, 'update'])
        ->name('issue-categories.update');
    Route::patch('issue-categories/{issue_category}/deactivate', [IssueCategoryController::class, 'deactivate'])
        ->name('issue-categories.deactivate');
});

// Resident: Report History & Details (PBI-17 to PBI-20)
Route::middleware(['auth', 'role:resident'])->group(function () {
    Route::livewire('reports', 'pages::reports.index')->name('reports.index');
    Route::livewire('reports/{report}', 'pages::reports.show')->name('reports.show');
    Route::livewire('reports/{report}/edit', 'pages::reports.edit')->name('reports.edit');
    Route::get('reports/{report}/photo', ReportPhotoController::class)->name('reports.photo');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Send signed-in users to their own home page (used by the admin sidebar).
Route::middleware('auth')->get('/dashboard', fn () => match (Auth::user()->role) {
    'admin' => redirect()->route('admin.regions.index'),
    'officer' => redirect('/officer/dashboard'),
    'technician' => redirect('/technician/tasks'),
    default => redirect()->route('resident.home'),
})->name('dashboard');

// Admin: Region Master Data (PBI-01 to PBI-04)
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('regions', RegionController::class)->except(['show']);
    });

// Temporary Resident Landing Page after Register/Login
Route::middleware(['auth', 'role:resident'])->get('/resident/home', function () {
    return 'Resident Home - Login berhasil sebagai '.Auth::user()->name;
})->name('resident.home');
