<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$legacy = '2026_11_24_000001_create_shop_tables';
$names = [
	'2026_11_24_000001_add_shop_fields_to_users_table',
	'2026_11_24_000002_create_categories_table',
	'2026_11_24_000003_create_subcategories_table',
	'2026_11_24_000004_create_manufacturers_table',
	'2026_11_24_000005_create_products_table',
	'2026_11_24_000006_create_sizes_table',
	'2026_11_24_000007_create_stock_items_table',
	'2026_11_24_000008_create_orders_table',
	'2026_11_24_000009_create_order_items_table',
];
$columns = [
	'users' => explode(' ', 'id login phone last_name first_name patronymic role'),
	'categories' => explode(' ', 'id name'),
	'subcategories' => explode(' ', 'id category_id name'),
	'manufacturers' => explode(' ', 'id name'),
	'products' => explode(
		' ',
		'id subcategory_id manufacturer_id name image description composition price'
	),
	'sizes' => explode(' ', 'id value'),
	'stock_items' => explode(' ', 'id product_id size_id quantity'),
	'orders' => explode(' ', 'id user_id client_name ordered_at total created_at updated_at'),
	'order_items' => explode(' ', 'id order_id stock_item_id quantity unit_price'),
];

try {
	if (is_file(database_path('migrations/' . $legacy . '.php'))) {
		throw new RuntimeException('Remove the old combined migration file first.');
	}

	foreach ($names as $name) {
		if (!is_file(database_path('migrations/' . $name . '.php'))) {
			throw new RuntimeException('Missing migration file: ' . $name);
		}
	}

	DB::transaction(function () use ($legacy, $names, $columns) {
		$old = DB::table('migrations')->where('migration', $legacy)->get();
		$existing = DB::table('migrations')->whereIn('migration', $names)->count();

		if ($old->isEmpty() && $existing === count($names)) {
			echo "Migration history is already updated.\n";
			return;
		}

		if ($old->count() !== 1 || $existing !== 0) {
			throw new RuntimeException('Unexpected migration history; no changes made.');
		}

		foreach ($columns as $table => $fields) {
			if (!Schema::hasTable($table) || !Schema::hasColumns($table, $fields)) {
				throw new RuntimeException('Unexpected schema: ' . $table);
			}
		}

		$batch = $old->first()->batch;
		DB::table('migrations')->where('migration', $legacy)->delete();

		foreach ($names as $name) {
			DB::table('migrations')->insert(['migration' => $name, 'batch' => $batch]);
		}

		echo "Migration history updated. Shop data was not modified.\n";
	});
} catch (Throwable $error) {
	fwrite(STDERR, $error->getMessage() . PHP_EOL);
	exit(1);
}
