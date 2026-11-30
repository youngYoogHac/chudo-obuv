<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockItem extends Model
{
	protected $guarded = [];
	public $timestamps = false;
	public function product()
	{
		return $this->belongsTo(Product::class);
	}

	public function size()
	{
		return $this->belongsTo(Size::class);
	}

	protected function casts(): array
	{
		return ['quantity' => 'integer'];
	}
}
