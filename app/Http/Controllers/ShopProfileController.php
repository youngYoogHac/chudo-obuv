<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ShopProfileController extends Controller
{
	public function edit(Request $r)
	{
		return Inertia::render('Shop/Profile');
	}

	public function update(Request $r)
	{
		$u = $r->user();
		$r->merge([
			'phone' => is_string($r->input('phone'))
				? preg_replace('/[+()\s-]/', '', $r->input('phone'))
				: $r->input('phone')
		]);
		$r->merge([
			'login' => is_string($r->input('login'))
				? strtolower($r->input('login'))
				: $r->input('login'),
			'email' => is_string($r->input('email'))
				? strtolower($r->input('email'))
				: $r->input('email')
		]);
		$d = $r->validate([
			'last_name' => 'required|string|max:100',
			'first_name' => 'required|string|max:100',
			'patronymic' => 'nullable|string|max:100',
			'login' => [
				'required',
				'regex:/^[a-zA-Z][a-zA-Z0-9_.-]{2,49}$/',
				Rule::unique('users')->ignore($u->id)
			],
			'email' => [
				'required',
				'email',
				'max:255',
				Rule::unique('users')->ignore($u->id)
			],
			'phone' => [
				'nullable',
				'regex:/^[0-9]{7,15}$/',
				Rule::unique('users')->ignore($u->id)
			]
		]);
		$d['name'] = trim(
			$d['last_name'] . ' ' . $d['first_name'] . ' ' . ($d['patronymic'] ?? '')
		);
		if ($d['email'] !== $u->email) {
			$u->email_verified_at = null;
		}
		$u->fill($d)->save();
		return back();
	}
}
