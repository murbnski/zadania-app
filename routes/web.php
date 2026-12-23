<?php

use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::view('/', 'home')->name('home');
    Route::view('/poradnik-cmp', 'cmp.index')->name('cmp.index');
    Route::view('/uzytkownicy', 'users.index')->name('users.index');
    Route::view('/uprawnienia', 'permissions.index')->name('permissions.index');

    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});
