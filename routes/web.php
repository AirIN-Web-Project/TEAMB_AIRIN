<?php

use App\Http\Controllers\Admin\IssueCategoryController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

// Admin routes — protected by auth and the admin role check.
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // Issue Categories — PBI-05 (create/store) + placeholder index for PBI-06.
    Route::get('issue-categories', [IssueCategoryController::class, 'index'])
        ->name('issue-categories.index');
    Route::get('issue-categories/create', [IssueCategoryController::class, 'create'])
        ->name('issue-categories.create');
    Route::post('issue-categories', [IssueCategoryController::class, 'store'])
        ->name('issue-categories.store');
});

require __DIR__.'/settings.php';
