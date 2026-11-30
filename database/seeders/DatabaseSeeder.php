<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
	public function run(): void
	{
		if (DB::table('products')->exists() || DB::table('users')->exists()) {
			throw new RuntimeException('Импорт рассчитан на пустую учебную БД.');
		}
		$data = json_decode(
			file_get_contents(database_path('data/import.json')),
			true,
			512,
			JSON_THROW_ON_ERROR
		);
		DB::transaction(
			function () use ($data) {
				$password = Hash::make('Practice2026!');
				foreach ($data['users'] as $i => $u) {
					DB::table('users')->insert(
						$u + [
							'id' => $i + 1,
							'name' => trim(
								$u['last_name'] . ' ' . $u['first_name'] . ' ' . $u['patronymic']
								),
							'email' => $u['login'] . '@example.test',
							'password' => $password,
							'created_at' => now(),
							'updated_at' => now()
						]
					);
				}
				foreach ($data['products'] as $i => $p) {
					$category = \App\Models\Category::firstOrCreate(['name' => $p['category']]);
					$subcategory = \App\Models\Subcategory::firstOrCreate([
						'category_id' => $category->id,
						'name' => $p['subcategory']
					]);
					$manufacturer = \App\Models\Manufacturer::firstOrCreate([
						'name' => $p['manufacturer']
					]);
					unset($p['category'], $p['subcategory'], $p['manufacturer']);
					DB::table('products')->insert(
						$p + [
							'id' => $i + 1,
							'subcategory_id' => $subcategory->id,
							'manufacturer_id' => $manufacturer->id
						]
					);
				}

				foreach ($data['sizes'] as $i => $size) {
					DB::table('sizes')
						->insert(['id' => $i + 1, 'value' => $size]);
				}
				foreach ($data['stocks'] as $i => $stock) {
					DB::table('stock_items')
						->insert($stock + ['id' => $i + 1]);
				}
				foreach ($data['orders'] as $o) {
					$items = $o['items'];
					unset($o['items']);
					$total = array_sum(array_map(
						fn ($item) => $item['quantity'] * $item['unit_price'],
						$items
					));
					DB::table('orders')->insert($o + [
						'total' => $total,
						'created_at' => now(),
						'updated_at' => now()
					]);
					foreach ($items as $item) {
						DB::table('order_items')->insert($item + ['order_id' => $o['id']]);
					}
				}
			}
		);
		if (DB::getDriverName() === 'pgsql') {
			$this->syncSequences();
		}
	}

	private function syncSequences(): void
	{
		$tables = ['users', 'products', 'sizes', 'stock_items', 'orders', 'order_items'];

		foreach ($tables as $table) {
			DB::select("
				SELECT setval(
					pg_get_serial_sequence('$table', 'id'),
					COALESCE(MAX(id), 1),
					MAX(id) IS NOT NULL
				)
				FROM $table
			");
		}
	}
}
