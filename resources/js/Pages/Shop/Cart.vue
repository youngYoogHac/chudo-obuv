<script setup>
import { computed, reactive, watch } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import ShopLayout from '@/Layouts/ShopLayout.vue';
import ShopErrors from '@/Components/ShopErrors.vue';
import { money, sizeLabel } from '@/shop';

const props = defineProps({
	items: Array,
	clients: Array
});
const quantities = reactive({});
watch(() => props.items, items => {
	for (const i of items) {
		quantities[i.stock.id] = i.quantity;
	}
}, { immediate: true });
const form = useForm({ user_id: '' });
const total = computed(() =>
	props.items.reduce((sum, i) => sum + i.quantity * i.stock.product.price, 0)
);

function update(i) {
	router.patch(
		'/cart/' + i.stock.id,
		{ quantity: quantities[i.stock.id] },
		{ preserveScroll: true }
	);
}

function remove(i) {
	router.delete('/cart/' + i.stock.id, { preserveScroll: true });
}
</script>

<template>
	<ShopLayout title="Корзина">
		<template #actions>
			<Link href="/" class="shop-btn shop-outline">В каталог</Link>
		</template>
		<ShopErrors :errors="$page.props.errors" />
		<div v-if="items.length" class="shop-checkout">
			<section class="shop-panel shop-cart-list">
				<article v-for="i in items" :key="i.stock.id" class="shop-cart-row">
					<img
						:src="'/images/products/'+i.stock.product.image"
						:alt="i.stock.product.name"
					/>
					<div>
						<h2>{{ i.stock.product.name }}</h2>
						<p>
							Размер {{ sizeLabel(i.stock.size.value) }} ·
							Доступно: {{ i.stock.quantity }}
						</p>
						<p>{{ money(i.stock.product.price) }} за пару</p>
					</div>
					<form class="shop-quantity" @submit.prevent="update(i)">
						<label>
							Количество
							<input
								v-model.number="quantities[i.stock.id]"
								required
								type="number"
								min="1"
								:max="i.stock.quantity"
							/>
						</label>
						<button class="shop-btn shop-outline">Сохранить</button>
					</form>
					<strong>{{ money(i.stock.product.price*i.quantity) }}</strong>
					<button class="shop-btn shop-danger" @click="remove(i)">Удалить</button>
				</article>
			</section>
			<aside class="shop-panel shop-summary">
				<h2>Ваш заказ</h2>
				<p>{{ items.length }} позиций</p>
				<label v-if="clients.length">
					Оформить для
					<select v-model="form.user_id">
						<option value="">Себя</option>
						<option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option>
					</select>
				</label>
				<div class="shop-total">
					<span>Итого</span>
					<strong>{{ money(total) }}</strong>
				</div>
				<button
					class="shop-btn"
					:disabled="
						form.processing || items.some(
							i => quantities[i.stock.id] !== i.quantity
								|| i.quantity > i.stock.quantity
						)
					"
					@click="form.post('/cart/checkout')"
				>
					Оформить заказ
				</button>
				<p class="shop-meta">
					Сохраните изменения количества перед оформлением.
					Наличие проверяется при оформлении.
				</p>
			</aside>
		</div>
		<div v-else class="shop-empty">
			<h2>Корзина пока пуста</h2>
			<p>Выберите обувь и размер в каталоге.</p>
			<Link href="/" class="shop-btn">Перейти в каталог</Link>
		</div>
	</ShopLayout>
</template>
