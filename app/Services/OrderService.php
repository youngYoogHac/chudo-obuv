<?php

namespace App\Services;

use App\Models\{Order, StockItem, User};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
	public function save(User $client, array $items, ?Order $existing = null): Order
	{
		return DB::transaction(
			function () use ($client, $items, $existing) {
				$previous = [];
				if ($existing) {
					$order = Order::query()->lockForUpdate()->findOrFail($existing->id);
					foreach ($order->items as $old) {
						$previous[$old->stock_item_id] = $old->unit_price;
						StockItem::whereKey($old->stock_item_id)->increment(
							'quantity',
							$old->quantity
						);
					}

					$order->items()->delete();
					$order->update(['user_id' => $client->id, 'client_name' => $client->name]);
				} else {
					$order = Order::create([
						'user_id' => $client->id,
						'client_name' => $client->name,
						'ordered_at' => now()->toDateString(),
						'total' => 0
					]);
				}

				$total = 0;
				usort($items, fn ($a, $b) => $a['stock_item_id'] <=> $b['stock_item_id']);
				foreach ($items as $item) {
					$stock = StockItem::with('product')->findOrFail($item['stock_item_id']);
					$qty = (int) $item['quantity'];
					// Atomic conditional update also works for SQLite.
					// The transaction rolls back on error.
					if (
						$qty < 1 || StockItem::whereKey($stock->id)->where(
							'quantity',
							'>=',
							$qty
						)->decrement('quantity', $qty) !== 1
					) {
						throw ValidationException::withMessages([
							'items' => 'Недостаточно товара: ' . $stock
								->product->name . '. Обновите количество.'
						]);
					}

					$price = $previous[$stock->id] ?? $stock->product->price;
					$order->items()->create([
						'stock_item_id' => $stock->id,
						'quantity' => $qty,
						'unit_price' => $price
					]);
					$total += $price * $qty;
				}

				$order->update(['total' => $total]);
				return $order;
			},
			3
		);
	}

	public function delete(Order $order): void
	{
		DB::transaction(
			function () use ($order) {
				$order = Order::query()->lockForUpdate()->findOrFail($order->id);
				foreach ($order->items as $item) {
					StockItem::whereKey($item->stock_item_id)
						->increment('quantity', $item->quantity);
				}
				$order->delete();
			},
			3
		);
	}
}
