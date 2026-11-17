<?php

use App\Http\Controllers\Admin\IssueCategoryController;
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

require __DIR__.'/settings.php';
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
