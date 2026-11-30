<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
	public function up(): void
	{
		Schema::create('stock_items', function (Blueprint $t) {
			$t->id();
			$t->foreignId('product_id')->constrained();
			$t->foreignId('size_id')->constrained();
			$t->unsignedInteger('quantity');
			$t->unique(['product_id', 'size_id']);
		});
	}

	public function down(): void
	{
		Schema::dropIfExists('stock_items');
	}
};
