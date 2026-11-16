<?php

use App\Http\Controllers\Admin\IssueCategoryController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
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
