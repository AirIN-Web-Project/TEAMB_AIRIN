<?php

use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/reports')->name('home');

Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
Route::get('/reports/{report}', [ReportController::class, 'show'])->name('reports.show');
Route::post('/reports/{report}/accept', [ReportController::class, 'accept'])->name('reports.accept');
Route::post('/reports/{report}/reject', [ReportController::class, 'reject'])->name('reports.reject');

require __DIR__.'/settings.php';
