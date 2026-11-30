<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
	use HasFactory, Notifiable;

	protected $fillable = [
		'name',
		'email',
		'password',
		'login',
		'phone',
		'last_name',
		'first_name',
		'patronymic'
	];
	protected $hidden = ['password', 'remember_token'];
	protected function casts(): array
	{
		return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
	}

	public function isStaff(): bool
	{
		return in_array($this->role, ['admin', 'manager'], true);
	}

	public function isAdmin(): bool
	{
		return $this->role === 'admin';
	}

	public function orders()
	{
		return $this->hasMany(Order::class);
	}
}
