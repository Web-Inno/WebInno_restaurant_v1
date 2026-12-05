<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\GuestMenuController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderItemController;
use App\Http\Controllers\TableController;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\AdminMiddleware;

Route::get('/welcome', function () {
    return view('welcome');
});

Route::get('/', [MenuController::class, 'index'])->name('home');

Route::get('/menu/{table:public_token}', [GuestMenuController::class, 'show'])->name('guest.menu');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/menus', [MenuController::class, 'index'])->name('menus.index');
Route::resource('menus', MenuController::class)->only(['show']);
Route::resource('orders', OrderController::class)->only(['create', 'store']);

Route::middleware('auth')->group(function () {
    Route::resource('menus', MenuController::class)->except(['index', 'show']);
    Route::resource('orders', OrderController::class)->except(['create', 'store']);


    Route::resource('order-items', OrderItemController::class)->parameters(['order-items' => 'orderItem']);
    Route::get('/tables/{table}/qr', [TableController::class, 'qr'])->name('tables.qr');
    Route::resource('tables', TableController::class);
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', AdminMiddleware::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get('/dashboard', function () {
            return view('admin.dashboard');
        })->name('dashboard');

        Route::get('/orders', function () {
            return view('admin.orders.index');
        })->name('orders');

    });

require __DIR__.'/auth.php';
