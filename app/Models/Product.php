<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
	protected $guarded = [];
	public $timestamps = false;
	public function subcategory()
	{
		return $this->belongsTo(Subcategory::class);
	}

	public function manufacturer()
	{
		return $this->belongsTo(Manufacturer::class);
	}

	public function stockItems()
	{
		return $this->hasMany(StockItem::class);
	}
}
