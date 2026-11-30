<script setup>
import { computed, ref, watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { money, sizeLabel } from '../shop';

const props = defineProps({
	product: Object,
	authenticated: Boolean
});
const available = computed(() => props.product.stock_items.filter(x => x.quantity > 0));
const form = useForm({
	stock_item_id: available.value[0]?.id ?? '',
	quantity: 1
});
const chosen = computed(() => available.value.find(s => s.id === Number(form.stock_item_id)));
const message = ref('');
watch(available, items => {
	if (!items.some(s => s.id === Number(form.stock_item_id))) {
		form.stock_item_id = items[0]?.id ?? '';
		form.quantity = 1;
	}
});

function add() {
	message.value = '';
	form.post('/cart', {
		preserveScroll: true,
		onSuccess: () => {
			message.value = 'Добавлено в корзину';
			form.quantity = 1;
		}
	});
}
</script>

<template>
	<article class="shop-product" :class="{'shop-low':Number(product.total_stock??0)<=3}">
		<div class="shop-product-image">
			<img
				:src="'/images/products/'+product.image"
				:alt="product.name"
				loading="lazy"
				@error="e => {
						if (!e.target.src.endsWith('/images/picture.png')) {
							e.target.src = '/images/picture.png'
						}
					}"
			/>
		</div>
		<div class="shop-product-body">
			<p class="shop-meta">
				{{ product.subcategory.category.name }} / {{ product.subcategory.name }}
			</p>
			<h2>{{ product.name }}</h2>
			<p class="shop-meta">Производитель: {{ product.manufacturer.name }}</p>
			<details>
				<summary>Описание и состав</summary>
				<p>{{ product.description }}</p>
				<p>{{ product.composition }}</p>
			</details>
			<div class="shop-sizes">
				<span
					v-for="s in product.stock_items"
					:key="s.id"
					:class="{'shop-size-empty':s.quantity===0}"
					:title="'Доступно: '+s.quantity"
				>
					{{ sizeLabel(s.size.value) }} · {{ s.quantity }} шт.
				</span>
			</div>
			<div class="shop-product-price">
				<strong>{{ money(product.price) }}</strong>
				<span>Остаток: {{ product.total_stock??0 }} пар</span>
			</div>
			<form
				v-if="authenticated && available.length"
				@submit.prevent="add"
				class="shop-add"
			>
				<label>
					Размер
					<select
						v-model="form.stock_item_id"
						@change="form.quantity=1;message=''"
						required
					>
						<option v-for="s in available" :key="s.id" :value="s.id">
							{{ sizeLabel(s.size.value) }}
						</option>
					</select>
				</label>
				<label>
					Кол-во
					<input
						v-model.number="form.quantity"
						type="number"
						min="1"
						:max="chosen?.quantity??1"
						required
					/>
				</label>
				<button class="shop-btn" :disabled="form.processing || !chosen">В корзину</button>
			</form>
			<Link
				v-else-if="!authenticated && available.length"
				href="/login"
				class="shop-btn shop-outline"
			>
				Войти для заказа
			</Link>
			<p v-else class="shop-meta">Нет в наличии</p>
			<p v-if="message" class="shop-success" role="status">{{ message }}</p>
			<p v-for="(e,k) in form.errors" :key="k" class="shop-errors">{{ e }}</p>
		</div>
	</article>
</template>
