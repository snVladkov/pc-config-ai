<?php

use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::builder')->name('home');

Route::livewire('builds/{build:uuid}', 'pages::shared-build')->name('builds.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
