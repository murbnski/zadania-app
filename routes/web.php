<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\GuideCategoryController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\GuideItemController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\UserActivationController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::view('/', 'home')->name('home');

    Route::middleware('can:guide:view')->prefix('cmp-guide')->name('cmp.')->group(function () {
        Route::get('/', [GuideController::class, 'index'])->name('index');
        Route::get('/{item}/file', [GuideController::class, 'file'])->name('file');
        Route::get('/{item}/thumbnail', [GuideController::class, 'thumbnail'])->name('thumbnail');

        // Management needs guide:edit, adding and deleting also need their own permission.
        Route::middleware('can:guide:edit')->group(function () {
            Route::prefix('media')->name('media.')->controller(GuideItemController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->middleware('can:guide:add')->name('create');
                Route::post('/', 'store')->middleware('can:guide:add')->name('store');
                Route::get('/{item}/edit', 'edit')->name('edit');
                Route::put('/{item}', 'update')->name('update');
                Route::delete('/{item}', 'destroy')->middleware('can:guide:delete')->name('destroy');
            });

            Route::prefix('categories')->name('categories.')->controller(GuideCategoryController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->middleware('can:guide:add')->name('create');
                Route::post('/', 'store')->middleware('can:guide:add')->name('store');
                Route::get('/{category}/edit', 'edit')->name('edit');
                Route::put('/{category}', 'update')->name('update');
                Route::delete('/{category}', 'destroy')->middleware('can:guide:delete')->name('destroy');
            });
        });
    });

    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');

    Route::middleware('can:users:view')->prefix('users')->name('users.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('/create', [UserController::class, 'create'])->middleware('can:users:add')->name('create');
        Route::post('/', [UserController::class, 'store'])->middleware('can:users:add')->name('store');
        Route::get('/{user}/edit', [UserController::class, 'edit'])->middleware('can:update,user')->name('edit');
        Route::put('/{user}', [UserController::class, 'update'])->middleware('can:update,user')->name('update');

        Route::post('/{user}/activation', [UserActivationController::class, 'store'])->middleware('can:changeStatus,user')->name('activate');
        Route::delete('/{user}/activation', [UserActivationController::class, 'destroy'])->middleware('can:changeStatus,user')->name('deactivate');
    });

    Route::middleware('can:permissions:view')->prefix('permissions')->name('permissions.')->group(function () {
        Route::get('/', [PermissionController::class, 'index'])->name('index');
        Route::put('/{module}', [PermissionController::class, 'update'])->middleware('can:permissions:edit')->name('update');
    });

    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});
