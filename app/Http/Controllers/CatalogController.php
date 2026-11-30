<?php

namespace App\Http\Controllers;

use App\Models\{Product, Category, Subcategory, Manufacturer, Size};
use Illuminate\Http\Request;
use Inertia\Inertia;

class CatalogController extends Controller
{
	public function index(Request $request)
	{
		// Public catalog: guests and authenticated users share the same read-only filters.
		$filters = $request->validate([
			'search' => 'nullable|string|max:120',
			'category' => 'nullable|integer',
			'subcategory' => 'nullable|integer',
			'manufacturer' => 'nullable|integer',
			'size' => 'nullable|integer',
			'sort' => 'nullable|in:name,price_asc,price_desc,stock_desc',
		]);
		$q = Product::query()
			->with(['subcategory.category', 'manufacturer', 'stockItems.size'])
			->withSum('stockItems as total_stock', 'quantity');
		if ($c = $filters['category'] ?? null) {
			$q->whereHas('subcategory', fn ($x) => $x->where('category_id', $c));
		}

		if ($c = $filters['subcategory'] ?? null) {
			$q->where('subcategory_id', $c);
		}

		if ($m = $filters['manufacturer'] ?? null) {
			$q->where('manufacturer_id', $m);
		}

		if ($s = $filters['size'] ?? null) {
			$q->whereHas(
				'stockItems',
				fn ($x) => $x->where('size_id', $s)->where('quantity', '>', 0)
			);
		}

		// SQLite LIKE is not case-insensitive for Cyrillic. Preserve Unicode search
		// using lightweight candidate rows before applying SQL pagination.
		$search = trim($filters['search'] ?? '');
		if ($search !== '') {
			$ids = Product::query()
				->join(
					'manufacturers',
					'manufacturers.id',
					'=',
					'products.manufacturer_id'
				)
				->select(
					'products.id',
					'products.name',
					'products.description',
					'manufacturers.name as manufacturer_name'
				)
				->toBase()
				->cursor()
				->filter(fn ($p) => mb_stripos(
					$p->name . ' ' . $p->description . ' ' . $p->manufacturer_name,
					$search
				) !== false)
				->pluck('id')
				->all();
			$q->whereIn('products.id', $ids);
		}

		match ($filters['sort'] ?? 'name') {
			'price_asc' => $q->orderBy('price'),
			'price_desc' => $q->orderByDesc('price'),
			'stock_desc' => $q->orderByDesc('total_stock'),
			default => $q->orderBy('name')
		};
		$products = $q->orderBy('id')->paginate(9)->appends($filters);
		if ($products->currentPage() > $products->lastPage()) {
			return redirect()->to($products->url($products->lastPage()));
		}

		return Inertia::render(
			'Shop/Catalog',
			[
				'products' => $products,
				'filters' => $filters,
				'categories' => Category::orderBy('name')->get(),
				'subcategories' => Subcategory::orderBy('name')->get(),
				'manufacturers' => Manufacturer::orderBy('name')->get(),
				'sizes' => Size::orderBy('value')->get()
			]
		);
	}
}
