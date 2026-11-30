<?php

namespace App\Http\Middleware;

use App\Models\Order;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrderAccess
{
	public function handle(Request $request, Closure $next): Response
	{
		$order = $request->route('order');
		abort_unless($order instanceof Order, 404);

		abort_unless(
			$request->attributes->get('shop.is_staff', false)
				|| $order->user_id === $request->user()->id,
			403
		);

		return $next($request);
	}
}
