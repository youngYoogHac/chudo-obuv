<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
	public function up(): void
	{
		$legacy = '2026_11_24_000001_create_shop_tables';

		if (is_file(database_path('migrations/' . $legacy . '.php'))) {
			throw new RuntimeException('Remove the old combined migration file first.');
		}

		if (DB::table('migrations')->where('migration', $legacy)->exists()) {
			throw new RuntimeException('Run php scripts/upgrade-shop-migrations.php first.');
		}

		Schema::table('users', function (Blueprint $t) {
			$t->string('login')->nullable()->unique();
			$t->string('phone')->nullable()->unique();
			$t->string('last_name')->default('');
			$t->string('first_name')->default('');
			$t->string('patronymic')->nullable();
			$t->string('role')->default('customer');
		});
	}

	public function down(): void
	{
		Schema::table('users', function (Blueprint $t) {
			$t->dropUnique(['login']);
			$t->dropUnique(['phone']);
			$t->dropColumn(['login', 'phone', 'last_name', 'first_name', 'patronymic', 'role']);
		});
	}
};
