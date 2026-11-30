<?php

namespace App\Http\Controllers;

use App\Models\{StockItem, User};
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CartController extends Controller
{
	private function cart(Request $r): array
	{
		return $r->session()->get('shop_cart_' . $r->user()->id, []);
	}

	private function saveCart(Request $r, array $cart): void
	{
		$r->session()->put('shop_cart_' . $r->user()->id, $cart);
	}

	private function check(StockItem $stock, int $qty): void
	{
		if ($qty > $stock->quantity) {
			throw ValidationException::withMessages([
				'quantity' => 'Недостаточно товара этого размера.'
			]);
		}
	}

	public function index(Request $r)
	{
		$cart = $this->cart($r);
		$items = StockItem::with('product', 'size')->whereIn('id', array_keys($cart))
			->get()->map(fn ($s) => ['stock' => $s, 'quantity' => $cart[$s->id]]);
		return Inertia::render(
			'Shop/Cart',
			[
				'items' => $items,
				'clients' => $r->attributes->get('shop.is_staff', false)
					? User::where('role', 'customer')->orderBy('name')->get(['id', 'name'])
					: []
			]
		);
	}

	public function add(Request $r)
	{
		$d = $r->validate([
			'stock_item_id' => 'required|integer|exists:stock_items,id',
			'quantity' => 'required|integer|min:1|max:100000'
		]);
		$stock = StockItem::findOrFail($d['stock_item_id']);
		$cart = $this->cart($r);
		$qty = ($cart[$stock->id] ?? 0) + $d['quantity'];
		$this->check($stock, $qty);
		$cart[$stock->id] = $qty;
		$this->saveCart($r, $cart);
		return back();
	}

	public function update(Request $r, StockItem $stockItem)
	{
		$d = $r->validate(['quantity' => 'required|integer|min:1|max:100000']);
		$cart = $this->cart($r);
		abort_unless(isset($cart[$stockItem->id]), 404);
		$this->check($stockItem, $d['quantity']);
		$cart[$stockItem->id] = $d['quantity'];
		$this->saveCart($r, $cart);
		return back();
	}

	public function remove(Request $r, StockItem $stockItem)
	{
		$cart = $this->cart($r);
		unset($cart[$stockItem->id]);
		$this->saveCart($r, $cart);
		return back();
	}

	public function checkout(Request $r, OrderService $service)
	{
		$cart = $this->cart($r);
		if (!$cart) {
			throw ValidationException::withMessages(['items' => 'Корзина пуста.']);
		}
		$client = $r->user();
		if ($r->attributes->get('shop.is_staff', false) && $r->filled('user_id')) {
			$d = $r->validate(['user_id' => 'required|integer|exists:users,id']);
			$client = User::where('role', 'customer')->findOrFail($d['user_id']);
		}

		$items = [];
		foreach ($cart as $id => $qty) {
			$items[] = ['stock_item_id' => $id, 'quantity' => $qty];
		}
		$order = $service->save($client, $items);
		$this->saveCart($r, []);
		return redirect()->route('orders.show', $order);
	}
}
