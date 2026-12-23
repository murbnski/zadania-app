<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\UserActivationController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::view('/', 'home')->name('home');
    Route::view('/cmp-guide', 'cmp.index')->name('cmp.index');
    Route::view('/permissions', 'permissions.index')->name('permissions.index');

    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');

    Route::middleware('can:manage-users')->prefix('users')->name('users.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('/create', [UserController::class, 'create'])->name('create');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit');
        Route::put('/{user}', [UserController::class, 'update'])->name('update');

        Route::post('/{user}/activation', [UserActivationController::class, 'store'])->name('activate');
        Route::delete('/{user}/activation', [UserActivationController::class, 'destroy'])->name('deactivate');
    });

    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});
