<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
	public function up(): void
	{
		Schema::table('users', function (Blueprint $t) {
			$t->string('login')->nullable()->unique();
			$t->string('phone')->nullable()->unique();
			$t->string('last_name')->default('');
			$t->string('first_name')->default('');
			$t->string('patronymic')->nullable();
			$t->string('role')->default('customer');
		});

		Schema::create('categories', function (Blueprint $t) {
			$t->id();
			$t->string('name')->unique();
		});

		Schema::create('subcategories', function (Blueprint $t) {
			$t->id();
			$t->foreignId('category_id')->constrained();
			$t->string('name');
			$t->unique(['category_id', 'name']);
		});

		Schema::create('manufacturers', function (Blueprint $t) {
			$t->id();
			$t->string('name')->unique();
		});

		Schema::create('products', function (Blueprint $t) {
			$t->id();
			$t->foreignId('subcategory_id')->constrained();
			$t->foreignId('manufacturer_id')->constrained();
			$t->string('name');
			$t->string('image');
			$t->text('description');
			$t->text('composition');
			$t->unsignedBigInteger('price');
		});

		Schema::create('sizes', function (Blueprint $t) {
			$t->id();
			$t->decimal('value', 4, 1)->unique();
		});

		Schema::create('stock_items', function (Blueprint $t) {
			$t->id();
			$t->foreignId('product_id')->constrained();
			$t->foreignId('size_id')->constrained();
			$t->unsignedInteger('quantity');
			$t->unique(['product_id', 'size_id']);
		});

		Schema::create('orders', function (Blueprint $t) {
			$t->id();
			$t->foreignId('user_id')->constrained();
			$t->string('client_name');
			$t->date('ordered_at');
			$t->unsignedBigInteger('total');
			$t->timestamps();
		});

		Schema::create('order_items', function (Blueprint $t) {
			$t->id();
			$t->foreignId('order_id')->constrained()->cascadeOnDelete();
			$t->foreignId('stock_item_id')->constrained();
			$t->unsignedInteger('quantity');
			$t->unsignedBigInteger('unit_price');
			$t->unique(['order_id', 'stock_item_id']);
		});
	}

	public function down(): void
	{
		foreach (
			[
				'order_items',
				'orders',
				'stock_items',
				'sizes',
				'products',
				'manufacturers',
				'subcategories',
				'categories'
			] as $table
		) {
			Schema::dropIfExists($table);
		}
		Schema::table('users', function (Blueprint $t) {
			$t->dropUnique(['login']);
			$t->dropUnique(['phone']);
			$t->dropColumn(['login', 'phone', 'last_name', 'first_name', 'patronymic', 'role']);
		});
	}
};
