<?php

namespace Tests\Feature;

use App\Models\{User, Order, StockItem, Product, Category};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ShopTest extends TestCase
{
	use RefreshDatabase;

	protected function setUp(): void
	{
		parent::setUp();
		$this->seed();
		$this->withoutVite();
	}

	private function account(string $login): User
	{
		return User::where('login', $login)->firstOrFail();
	}

	public function test_shop_middleware_aliases_are_registered(): void
	{
		$aliases = app('router')->getMiddleware();

		$this->assertSame(
			\App\Http\Middleware\RequireRole::class,
			$aliases['role']
		);
		$this->assertSame(
			\App\Http\Middleware\ResolveShopPermissions::class,
			$aliases['shop.permissions']
		);
		$this->assertSame(
			\App\Http\Middleware\EnsureOrderAccess::class,
			$aliases['order.access']
		);
	}

	public function test_import_counts_and_guest_catalog(): void
	{
		$this->assertDatabaseCount('products', 31);
		$this->assertDatabaseCount('sizes', 35);
		$this->assertDatabaseCount('stock_items', 92);
		$this->assertDatabaseCount('users', 20);
		$this->assertDatabaseCount('orders', 10);
		$this->assertDatabaseCount('order_items', 30);
		$this->assertEquals(1274, DB::table('stock_items')->sum('quantity'));
		$this->get('/')->assertOk()->assertInertia(
			fn (Assert $p) => $p->component('Shop/Catalog')->has('products.data', 9)
				->where('products.total', 31)->where('products.last_page', 4)
		);
		$this->get('/cart')->assertRedirect('/login');
	}

	public function test_catalog_pagination_and_search(): void
	{
		$this->get('/?page=4')->assertInertia(
			fn (Assert $p) => $p->component('Shop/Catalog')->has('products.data', 4)
				->where('products.current_page', 4)->where('products.total', 31)
		);
		$this->get('/?page=99')->assertRedirectContains('page=4');
		$this->actingAs($this->account('asidorova'));
		$this->get('/?sort=price_asc')->assertInertia(
			fn (Assert $p) => $p->where('products.total', 31)->where(
				'products.next_page_url',
				fn ($url) => str_contains($url, 'sort=price_asc') && str_contains($url, 'page=2')
			)
		);
		$this->get('/?search=' . urlencode('ЗВЁЗДОЧКА'))
			->assertInertia(fn (Assert $p) => $p
				->has('products.data', 1)
				->where('products.total', 1)
			);
		$this->get('/?search=not-a-real-product')
			->assertInertia(fn (Assert $p) => $p
				->has('products.data', 0)
				->where('products.total', 0)
			);
	}

	public function test_guest_can_search_filter_sort_and_paginate_catalog(): void
	{
		$category = Category::where('name', 'Женская обувь')->firstOrFail();
		$query = http_build_query(['category' => $category->id, 'sort' => 'price_asc']);
		$expected = Product::whereHas(
			'subcategory',
			fn ($q) => $q->where('category_id', $category->id)
		)->orderBy('price')->orderBy('id')->pluck('id')->all();
		$this->assertCount(13, $expected);
		$this->get('/?' . $query)->assertOk()->assertInertia(
			fn (Assert $p) => $p->component('Shop/Catalog')->has('products.data', 9)
				->where('products.total', 13)->where('products.last_page', 2)
				->where(
				'products.data',
				fn ($rows) => collect($rows)->pluck('id')->all() === array_slice($expected, 0, 9)
			)->where(
				'products.next_page_url',
				fn ($url) => str_contains($url, 'category=' . $category->id) && str_contains(
					$url,
					'sort=price_asc'
				) && str_contains($url, 'page=2')
			)
		);
		$this->get('/?' . $query . '&page=2')->assertOk()->assertInertia(
			fn (Assert $p) => $p->has('products.data', 4)->where('products.total', 13)
				->where('products.current_page', 2)->where(
				'products.data',
				fn ($rows) => collect($rows)->pluck('id')->all() === array_slice($expected, 9)
			)
		);
		$this->get('/?search=' . urlencode('ЗВЁЗДОЧКА'))->assertOk()
			->assertInertia(fn (Assert $p) => $p
				->where('products.total', 1)
				->where('products.data.0.id', 1)
			);
		$product = Product::findOrFail(1);
		$stock = $product->stockItems()->where('quantity', '>', 0)->firstOrFail();
		$query = http_build_query([
			'search' => 'ЗВЁЗДОЧКА',
			'category' => $product->subcategory->category_id,
			'subcategory' => $product->subcategory_id,
			'manufacturer' => $product->manufacturer_id,
			'size' => $stock->size_id
		]);
		$this->get('/?' . $query)->assertOk()
			->assertInertia(fn (Assert $p) => $p
				->where('products.total', 1)
				->where('products.data.0.id', 1)
			);
		$this->get('/?search=not-a-real-product')->assertOk()
			->assertInertia(fn (Assert $p) => $p
				->has('products.data', 0)
				->where('products.total', 0)
			);
		$this->get('/?sort=invalid')->assertSessionHasErrors('sort');
		$this->assertGuest();
	}

	public function test_guest_filters_do_not_grant_order_or_cart_permissions(): void
	{
		$stock = StockItem::firstOrFail();
		$before = $stock->quantity;
		foreach (
			[
				'/cart',
				'/orders',
				'/orders/1',
				'/orders/create',
				'/orders/1/edit',
				'/profile'
			] as $url
		) {
			$this->get($url)->assertRedirect('/login');
		}

		$this->post('/cart', ['stock_item_id' => $stock->id, 'quantity' => 1])
			->assertRedirect('/login');
		$this->post('/cart/checkout')->assertRedirect('/login');
		$this->post('/orders', [])->assertRedirect('/login');
		$this->put('/orders/1', [])->assertRedirect('/login');
		$this->delete('/orders/1')->assertRedirect('/login');
		$this->assertDatabaseCount('orders', 10);
		$this->assertEquals($before, $stock->fresh()->quantity);
		$this->assertGuest();
	}

	public function test_staff_orders_pagination(): void
	{
		$this->actingAs($this->account('papetrov'));
		$this->get('/orders?page=2')->assertInertia(
			fn (Assert $p) => $p->component('Shop/Orders')->has('orders.data', 5)
				->where('orders.total', 10)->where('orders.current_page', 2)
				->where('orders.last_page', 2)
		);
		$this->actingAs($this->account('asidorova'));
		$this->get('/orders?page=2')->assertRedirect('/orders?page=1');
	}

	public function test_login_by_imported_login_and_email(): void
	{
		$this->post('/login', ['identifier' => 'isivanov', 'password' => 'Practice2026!'])
			->assertRedirect('/dashboard');
		$this->assertAuthenticatedAs($this->account('isivanov'));
		$this->post('/logout');
		$this->post(
			'/login',
			['identifier' => 'asidorova@example.test', 'password' => 'Practice2026!']
		)->assertRedirect('/dashboard');
		$this->assertAuthenticatedAs($this->account('asidorova'));
	}

	public function test_customer_permissions_and_own_history(): void
	{
		$this->actingAs($this->account('asidorova'));
		$this->get('/orders')->assertInertia(
			fn (Assert $p) => $p->component('Shop/Orders')->has('orders.data', 1)
				->where('orders.total', 1)
		);
		$this->get('/orders/2')->assertForbidden();
		$this->get('/orders/create')->assertForbidden();
		$this->delete('/orders/1')->assertForbidden();
		$this->get('/orders/1/edit')->assertForbidden();
	}

	public function test_role_middleware_protects_order_routes(): void
	{
		$customer = $this->account('asidorova');
		$this->actingAs($customer);
		$this->get('/orders/1')->assertOk();
		$this->get('/orders/2')->assertForbidden();
		$this->post('/orders', [])->assertForbidden();
		$this->put('/orders/1', [])->assertForbidden();
		$this->patch('/orders/1', [])->assertForbidden();
		$this->delete('/orders/1')->assertForbidden();

		$this->actingAs($this->account('papetrov'));
		$this->get('/orders/create')->assertOk();
		$this->get('/orders/2')->assertOk();
		$this->get('/orders/1/edit')->assertForbidden();
		$this->put('/orders/1', [])->assertForbidden();
		$this->patch('/orders/1', [])->assertForbidden();

		$this->actingAs($this->account('isivanov'));
		$this->get('/orders/create')->assertOk();
		$this->get('/orders/1/edit')->assertOk();
		$this->get('/orders/2')->assertOk();
		$this->assertDatabaseCount('orders', 10);
	}

	public function test_checkout_permissions_are_resolved_by_middleware(): void
	{
		$customer = $this->account('asidorova');
		$other = $this->account('dsmirnov');
		$stock = StockItem::where('quantity', '>=', 2)->firstOrFail();

		$this->actingAs($customer);
		$this->get('/cart')->assertInertia(fn (Assert $p) => $p->has('clients', 0));
		$this->post('/cart', ['stock_item_id' => $stock->id, 'quantity' => 1]);
		$this->post('/cart/checkout', ['user_id' => $other->id])
			->assertSessionHasNoErrors();
		$this->assertEquals($customer->id, Order::latest('id')->firstOrFail()->user_id);

		$this->actingAs($this->account('papetrov'));
		$this->get('/cart')->assertInertia(fn (Assert $p) => $p->has('clients', 9));
		$this->post('/cart', ['stock_item_id' => $stock->id, 'quantity' => 1]);
		$this->post('/cart/checkout', ['user_id' => $other->id])
			->assertSessionHasNoErrors();
		$this->assertEquals($other->id, Order::latest('id')->firstOrFail()->user_id);
	}

	public function test_cart_checkout_and_manager_delete_restore_stock(): void
	{
		$stock = StockItem::firstOrFail();
		$before = $stock->quantity;
		$this->actingAs($this->account('asidorova'));
		$this->post('/cart', ['stock_item_id' => $stock->id, 'quantity' => 2])
			->assertSessionHasNoErrors();
		$this->patch('/cart/' . $stock->id, ['quantity' => 3])->assertSessionHasNoErrors();
		$this->post('/cart/checkout')->assertSessionHasNoErrors();
		$order = Order::latest('id')->firstOrFail();
		$this->assertEquals($before - 3, $stock->fresh()->quantity);
		$this->assertEquals($stock->product->price * 3, $order->total);
		$this->actingAs($this->account('papetrov'));
		$this->get('/orders/' . $order->id . '/edit')->assertForbidden();
		$this->delete('/orders/' . $order->id)->assertRedirect('/orders');
		$this->assertEquals($before, $stock->fresh()->quantity);
	}

	public function test_admin_edit_rolls_back_if_stock_is_insufficient(): void
	{
		$this->actingAs($this->account('isivanov'));
		$order = Order::findOrFail(1);
		$old = $order->items()->firstOrFail();
		$stock = $old->stockItem;
		$before = $stock->quantity;
		$this->put(
			'/orders/1',
			[
				'user_id' => $order->user_id,
				'items' => [['stock_item_id' => $stock->id, 'quantity' => 99999]]
			]
		)->assertSessionHasErrors('items');
		$this->assertEquals($before, $stock->fresh()->quantity);
		$this->assertDatabaseHas(
			'order_items',
			['id' => $old->id, 'quantity' => $old->quantity]
		);
		$this->put(
			'/orders/1',
			[
				'user_id' => $order->user_id,
				'items' => [['stock_item_id' => $stock->id, 'quantity' => 2]]
			]
		)->assertSessionHasNoErrors();
		$this->assertEquals($before + $old->quantity - 2, $stock->fresh()->quantity);
		$this->assertEquals($old->unit_price * 2, $order->fresh()->total);
	}

	public function test_phone_login_after_profile_update(): void
	{
		$u = $this->account('asidorova');
		$this->actingAs($u);
		$this->patch(
			'/profile',
			[
				'last_name' => $u->last_name,
				'first_name' => $u->first_name,
				'patronymic' => $u->patronymic,
				'login' => $u->login,
				'email' => $u->email,
				'phone' => '+1 (202) 555-0101'
			]
		)->assertSessionHasNoErrors();
		$this->post('/logout');
		$this->post(
			'/login',
			['identifier' => '+1 (202) 555-0101', 'password' => 'Practice2026!']
		)->assertSessionHasNoErrors();
		$this->assertAuthenticatedAs($u);
	}
}
