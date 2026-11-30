<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Size extends Model
{
	protected $guarded = [];
	public $timestamps = false;
	protected function casts(): array
	{
		return ['value' => 'decimal:1'];
	}
}
