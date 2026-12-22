<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\SalesController as AdminSalesController;
use App\Http\Controllers\NaskahGravureController;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/naskah', [NaskahGravureController::class, 'index'])->name('naskah.index');
    Route::post('/naskah', [NaskahGravureController::class, 'store'])->name('naskah.store');
    Route::get('/naskah/{naskah}/edit', [NaskahGravureController::class, 'edit'])->name('naskah.edit');
    Route::put('/naskah/{naskah}', [NaskahGravureController::class, 'update'])->name('naskah.update');
    Route::delete('/naskah/{naskah}', [NaskahGravureController::class, 'destroy'])->name('naskah.destroy');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    // Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/export', [OrderController::class, 'export'])->name('orders.export');
    Route::get('/orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
    Route::put('/orders/{order}', [OrderController::class, 'update'])->name('orders.update');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');

        Route::get('/customers', [AdminCustomerController::class, 'index'])->name('customers.index');
        Route::post('/customers', [AdminCustomerController::class, 'store'])->name('customers.store');
        Route::put('/customers/{customer}', [AdminCustomerController::class, 'update'])->name('customers.update');
        Route::delete('/customers/{customer}', [AdminCustomerController::class, 'destroy'])->name('customers.destroy');

        Route::get('/sales', [AdminSalesController::class, 'index'])->name('sales.index');
        Route::post('/sales', [AdminSalesController::class, 'store'])->name('sales.store');
        Route::put('/sales/{sales}', [AdminSalesController::class, 'update'])->name('sales.update');
        Route::delete('/sales/{sales}', [AdminSalesController::class, 'destroy'])->name('sales.destroy');
    });
});

