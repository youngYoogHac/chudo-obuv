<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
	public function up(): void
	{
		Schema::create('sizes', function (Blueprint $t) {
			$t->id();
			$t->decimal('value', 4, 1)->unique();
		});
	}

	public function down(): void
	{
		Schema::dropIfExists('sizes');
	}
};
