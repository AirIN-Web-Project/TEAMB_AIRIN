<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

if (app()->isLocal()) {
    // Local demo shortcut: open the report form without logging in.
    Route::get('/', function () {
        if (($user = User::query()->where('email', 'test@example.com')->first()) && ! Auth::check()) {
            Auth::login($user);
        }

        return redirect()->route('reports.create');
    })->name('home');
} else {
    Route::redirect('/', '/reports/create')->name('home');
}

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    Route::livewire('reports/create', 'pages::reports.create')->name('reports.create');
});

require __DIR__.'/settings.php';
