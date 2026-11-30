<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveShopPermissions
{
	public function handle(Request $request, Closure $next): Response
	{
		$staff = in_array($request->user()?->role, ['admin', 'manager'], true);
		$request->attributes->set('shop.is_staff', $staff);

		return $next($request);
	}
}
