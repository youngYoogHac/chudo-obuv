<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({ title: String });
const page = usePage();
const user = computed(() => page.props.auth?.user);
const staff = computed(() => ['admin', 'manager'].includes(user.value?.role));
const labels = {
	admin: 'Администратор',
	manager: 'Менеджер',
	customer: 'Клиент'
};
</script>

<template>
	<Head :title="title" />
	<div class="shop-shell">
		<header class="shop-header">
			<div class="shop-container shop-nav">
				<Link href="/" class="shop-brand">
					<img src="/images/logo.png" alt="Чудо Обувь" />
					<span>
						Чудо Обувь
						<small>Магазин обуви</small>
					</span>
				</Link>
				<nav aria-label="Главная навигация">
					<Link href="/" :class="{'active':page.url.split('?')[0]==='/'}">Каталог</Link>
					<template v-if="user">
						<Link href="/cart" :class="{'active':page.url==='/cart'}">Корзина</Link>
						<Link
							href="/orders"
							:class="{'active':page.url.startsWith('/orders')}"
						>
							{{ staff ? 'Заказы' : 'Мои заказы' }}
						</Link>
						<Link href="/profile" :class="{'active':page.url==='/profile'}">
							Профиль
						</Link>
						<Link
							href="/logout"
							method="post"
							as="button"
							class="shop-link"
						>
							Выйти
						</Link>
					</template>
					<Link v-else href="/login" class="shop-btn">Войти</Link>
				</nav>
			</div>
		</header>
		<main class="shop-container shop-main">
			<div class="shop-heading">
				<div>
					<p class="shop-eyebrow">ЧУДО ОБУВЬ / {{ title }}</p>
					<h1>{{ title }}</h1>
				</div>
				<div v-if="user" class="shop-user">
					{{ user.name }}
					<small>{{ labels[user.role] }}</small>
				</div>
				<slot name="actions" />
			</div>
			<slot />
		</main>
		<footer class="shop-footer">
			<div class="shop-container">Чудо Обувь · Каталог и управление заказами</div>
		</footer>
	</div>
</template>
