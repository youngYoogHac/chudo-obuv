<?php

use App\Http\Middleware\EnsureOrderAccess;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RequireRole;
use App\Http\Middleware\ResolveShopPermissions;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;

return Application::configure(basePath: dirname(__DIR__))
	->withRouting(
		web: __DIR__ . '/../routes/web.php',
		commands: __DIR__ . '/../routes/console.php',
		health: '/up'
	)
	->withMiddleware(function (Middleware $middleware): void {
		$middleware->web(append: [
			HandleInertiaRequests::class,
			AddLinkHeadersForPreloadedAssets::class
		]);

		$middleware->alias([
			'role' => RequireRole::class,
			'shop.permissions' => ResolveShopPermissions::class,
			'order.access' => EnsureOrderAccess::class
		]);
	})
	->withExceptions(function (Exceptions $exceptions): void {
		//
	})
	->create();
