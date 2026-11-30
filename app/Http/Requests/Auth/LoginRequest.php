<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
	public function authorize(): bool
	{
		return true;
	}

	public function rules(): array
	{
		return [
			'identifier' => ['required', 'string', 'max:255'],
			'password' => ['required', 'string']
		];
	}

	public function authenticate(): void
	{
		$id = trim($this->input('identifier'));
		$field = filter_var($id, FILTER_VALIDATE_EMAIL)
			? 'email'
			: (preg_match('/^\+?[\d\s()\-]+$/', $id) ? 'phone' : 'login');
		$id = $field === 'phone' ? preg_replace('/[^0-9]/', '', $id) : Str::lower($id);
		$key = $field . '|' . $id . '|' . $this->ip();
		if (RateLimiter::tooManyAttempts($key, 5)) {
			event(new Lockout($this));
			throw ValidationException::withMessages([
				'identifier' => 'Слишком много попыток. Повторите через '
					. RateLimiter::availableIn($key) . ' сек.'
			]);
		}

		if (
			!Auth::attempt(
				[$field => $id, 'password' => $this->input('password')],
				$this->boolean('remember')
			)
		) {
			RateLimiter::hit($key);
			throw ValidationException::withMessages([
				'identifier' => 'Неверный логин, телефон, email или пароль.'
			]);
		}

		RateLimiter::clear($key);
	}
}
