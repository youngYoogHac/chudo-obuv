<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
	protected $guarded = [];
	public $timestamps = false;
	public function stockItem()
	{
		return $this->belongsTo(StockItem::class);
	}

	public function order()
	{
		return $this->belongsTo(Order::class);
	}

	protected function casts(): array
	{
		return ['quantity' => 'integer', 'unit_price' => 'integer'];
	}
}
