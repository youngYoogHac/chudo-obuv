<?php

namespace App\Http\Controllers;

use App\Models\{Order, StockItem, User};
use App\Services\OrderService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class OrderController extends Controller
{
	public function index(Request $r)
	{
		$q = Order::withCount('items')->orderByDesc('ordered_at')->orderByDesc('id');
		if (!$r->attributes->get('shop.is_staff', false)) {
			$q->where('user_id', $r->user()->id);
		}
		$orders = $q->paginate(5)->withQueryString();
		if ($orders->currentPage() > $orders->lastPage()) {
			return redirect()->to($orders->url($orders->lastPage()));
		}

		return Inertia::render('Shop/Orders', ['orders' => $orders]);
	}

	public function show(Order $order)
	{
		return Inertia::render(
			'Shop/OrderShow',
			[
				'order' => $order->load('items.stockItem.product', 'items.stockItem.size')
			]
		);
	}

	private function editor(?Order $order = null)
	{
		$stocks = StockItem::with('product', 'size')->orderBy('product_id')
			->orderBy('size_id')->get();
		if ($order) {
			$order->load('items');
			foreach ($order->items as $item) {
				if ($stock = $stocks->firstWhere('id', $item->stock_item_id)) {
					$stock->quantity += $item->quantity;
				}
			}
		}

		return Inertia::render(
			'Shop/OrderEditor',
			[
				'order' => $order,
				'stocks' => $stocks,
				'clients' => User::where('role', 'customer')->orWhere('id', $order?->user_id)
					->orderBy('name')->get(['id', 'name'])
			]
		);
	}

	public function create()
	{
		return $this->editor();
	}

	public function edit(Order $order)
	{
		return $this->editor($order);
	}

	private function validated(Request $r, ?Order $order = null): array
	{
		$data = $r->validate([
			'user_id' => 'required|integer|exists:users,id',
			'items' => 'required|array|min:1|max:200',
			'items.*.stock_item_id' => 'required|integer|distinct|exists:stock_items,id',
			'items.*.quantity' => 'required|integer|min:1|max:100000'
		]);
		$client = User::findOrFail($data['user_id']);
		abort_unless(
			$client->role === 'customer' || ($order && $order->user_id === $client->id),
			422
		);
		return [$client, $data['items']];
	}

	public function store(Request $r, OrderService $service)
	{
		[$client, $items] = $this->validated($r);
		$order = $service->save($client, $items);
		return redirect()->route('orders.show', $order);
	}

	public function update(Request $r, Order $order, OrderService $service)
	{
		[$client, $items] = $this->validated($r, $order);
		$service->save($client, $items, $order);
		return redirect()->route('orders.show', $order);
	}

	public function destroy(Order $order, OrderService $service)
	{
		$service->delete($order);
		return redirect()->route('orders.index');
	}
}
