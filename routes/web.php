<?php

use App\Http\Controllers\TechnicianController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    // Add the admin authorization check here when the role system is ready.
    Route::livewire('technicians', 'pages::technicians.index')->name('technicians.index');
    Route::livewire('technicians/{technician}/edit', 'pages::technicians.edit')->name('technicians.edit');
    Route::get('technicians/create', [TechnicianController::class, 'create'])->name('technicians.create');
    Route::post('technicians', [TechnicianController::class, 'store'])->name('technicians.store');

    Route::redirect('admin/technicians', '/technicians')->name('admin.technicians.index');
});

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'verified', 'admin'])
    ->group(function () {
        Route::get('technicians/create', [TechnicianController::class, 'create'])->name('technicians.create');
        Route::post('technicians', [TechnicianController::class, 'store'])->name('technicians.store');
    });

require __DIR__.'/settings.php';
