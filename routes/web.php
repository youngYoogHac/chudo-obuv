<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ShopProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogController::class, 'index'])->name('catalog');
Route::middleware('auth')->group(
	function () {
		Route::get('/dashboard', fn () => redirect()->route('catalog'))->name('dashboard');
		Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
		Route::post('/cart', [CartController::class, 'add'])->name('cart.add');
		Route::patch('/cart/{stockItem}', [CartController::class, 'update'])
			->name('cart.update');
		Route::delete('/cart/{stockItem}', [CartController::class, 'remove'])
			->name('cart.remove');
		Route::post('/cart/checkout', [CartController::class, 'checkout'])
			->name('cart.checkout');
		Route::get('/profile', [ShopProfileController::class, 'edit'])->name('profile.edit');
		Route::patch('/profile', [ShopProfileController::class, 'update'])
			->name('profile.update');
		Route::resource('orders', OrderController::class)->only([
		'index', 'create', 'store', 'show', 'edit', 'update', 'destroy'
	]);
	}
);
require __DIR__ . '/auth.php';
