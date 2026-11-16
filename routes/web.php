<?php

use App\Http\Controllers\ReportPhotoController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    Route::livewire('reports', 'pages::reports.index')->name('reports.index');
    Route::livewire('reports/{report}', 'pages::reports.show')->name('reports.show');
    Route::livewire('reports/{report}/edit', 'pages::reports.edit')->name('reports.edit');
    Route::get('reports/{report}/photo', ReportPhotoController::class)->name('reports.photo');
});

require __DIR__.'/settings.php';
