<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
	public function up(): void
	{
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
	}

	public function down(): void
	{
		Schema::dropIfExists('products');
	}
};
