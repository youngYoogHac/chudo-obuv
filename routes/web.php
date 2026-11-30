<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ShopProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogController::class, 'index'])->name('catalog');

Route::middleware(['auth', 'shop.permissions'])->group(function () {
	Route::get('/dashboard', fn () => redirect()->route('catalog'))->name('dashboard');
	Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
	Route::post('/cart', [CartController::class, 'add'])->name('cart.add');
	Route::patch('/cart/{stockItem}', [CartController::class, 'update'])->name('cart.update');
	Route::delete('/cart/{stockItem}', [CartController::class, 'remove'])->name('cart.remove');
	Route::post('/cart/checkout', [CartController::class, 'checkout'])->name('cart.checkout');
	Route::get('/profile', [ShopProfileController::class, 'edit'])->name('profile.edit');
	Route::patch('/profile', [ShopProfileController::class, 'update'])->name('profile.update');

	Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');

	Route::middleware('role:admin,manager')->group(function () {
		Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
		Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
		Route::delete('/orders/{order}', [OrderController::class, 'destroy'])
			->name('orders.destroy');
	});

	Route::get('/orders/{order}', [OrderController::class, 'show'])
		->middleware('order.access')
		->name('orders.show');

	Route::middleware('role:admin')->group(function () {
		Route::get('/orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
		Route::match(['put', 'patch'], '/orders/{order}', [OrderController::class, 'update'])
			->name('orders.update');
	});
});

require __DIR__ . '/auth.php';
