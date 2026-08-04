<?php

use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::redirect('login', '/')->name('login');
});

Route::post('logout', App\Livewire\Actions\Logout::class)->name('logout');
