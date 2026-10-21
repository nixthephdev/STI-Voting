<?php

use App\Livewire\Actions\Logout;
use App\Livewire\Admin;
use App\Livewire\Auth\ChangePassword;
use App\Livewire\Auth\Login;
use App\Livewire\Student;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', Login::class)->name('login');
});

Route::middleware(['auth', 'account'])->group(function () {
    Route::get('/', fn () => redirect()->route(auth()->user()->isAdmin() ? 'admin.dashboard' : 'dashboard'))->name('home');
    Route::get('password/change', ChangePassword::class)->name('password.change');
    Route::post('logout', Logout::class)->name('logout');

    Route::middleware('can:student')->group(function () {
        Route::get('dashboard', Student\Dashboard::class)->name('dashboard');
    });

    Route::middleware('can:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', Admin\Dashboard::class)->name('dashboard');
    });
});
