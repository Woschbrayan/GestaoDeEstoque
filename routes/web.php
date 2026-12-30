<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MovementController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [SessionController::class, 'create'])->name('login');
    Route::post('login', [SessionController::class, 'store']);
});

Route::middleware(['auth', 'auth.session', 'active'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::post('logout', [SessionController::class, 'destroy'])->name('logout');

    Route::middleware('can:manage-catalog')->group(function () {
        Route::resource('products', ProductController::class)->only(['create', 'store', 'edit', 'update']);
        Route::put('products/{product}/archive', [ProductController::class, 'archive'])->name('products.archive');
        Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('reports', [ReportController::class, 'index'])->name('reports');
        Route::get('reports/movements.csv', [ReportController::class, 'movements'])->name('reports.movements');
        Route::get('reports/valuation.csv', [ReportController::class, 'valuation'])->name('reports.valuation');
    });

    Route::resource('products', ProductController::class)->only(['index', 'show']);
    Route::post('products/{product}/movements', [MovementController::class, 'store'])->name('movements.store');
    Route::get('movements', [MovementController::class, 'index'])->name('movements');

    Route::resource('users', UserController::class)->only(['index', 'store', 'update'])->middleware('can:manage-users');

    Route::get('account', [AccountController::class, 'show'])->name('account');
    Route::put('account/password', [AccountController::class, 'password'])->name('account.password')->middleware('throttle:6,1');
    Route::post('account/tokens', [AccountController::class, 'createToken'])->name('tokens.store');
    Route::delete('account/tokens/{token}', [AccountController::class, 'revokeToken'])->name('tokens.destroy')->whereNumber('token');
});
