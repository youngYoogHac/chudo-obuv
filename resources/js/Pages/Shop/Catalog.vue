<script setup>
import { computed, reactive, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import ShopLayout from '@/Layouts/ShopLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import ProductCard from '@/Components/ProductCard.vue';
import ShopErrors from '@/Components/ShopErrors.vue';
import { sizeLabel } from '@/shop';

const props = defineProps({
	products: Object,
	filters: [Object, Array],
	categories: Array,
	subcategories: Array,
	manufacturers: Array,
	sizes: Array
});
const page = usePage();
const user = computed(() => page.props.auth?.user);
const defaults = {
	search: '',
	category: '',
	subcategory: '',
	manufacturer: '',
	size: '',
	sort: 'name'
};
const filters = reactive({
	...defaults,
	...props.filters
});
watch(() => props.filters, value => Object.assign(filters, defaults, value));
const subs = computed(() =>
	props.subcategories.filter(
		s => !filters.category || s.category_id === Number(filters.category)
	)
);

function search() {
	router.get(
		'/',
		Object.fromEntries(
			Object.entries(filters).filter(([, v]) => v !== '' && v !== null)
		),
		{
			preserveState: true,
			preserveScroll: true,
			replace: true
		}
	);
}

function clear() {
	Object.assign(filters, {
		search: '',
		category: '',
		subcategory: '',
		manufacturer: '',
		size: '',
		sort: 'name'
	});
	search();
}
</script>

<template>
	<ShopLayout title="Каталог обуви">
		<section class="shop-banner">
			<div>
				<span class="shop-eyebrow">КАТАЛОГ МОДЕЛЕЙ</span>
				<h2>Найдите свою пару</h2>
				<p>
					Женская, мужская и детская обувь.
					Выберите модель и подходящий размер из доступных в наличии.
				</p>
			</div>
			<span class="shop-count">
				{{ products.total }}
				<small>моделей в каталоге</small>
			</span>
		</section>
		<form class="shop-filter shop-panel" @submit.prevent="search">
			<label class="shop-search">
				Поиск
				<input v-model="filters.search" placeholder="Название или производитель" />
			</label>
			<label>
				Категория
				<select v-model="filters.category" @change="filters.subcategory=''">
					<option value="">Все категории</option>
					<option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
				</select>
			</label>
			<label>
				Подкатегория
				<select v-model="filters.subcategory">
					<option value="">Все</option>
					<option v-for="c in subs" :key="c.id" :value="c.id">{{ c.name }}</option>
				</select>
			</label>
			<label>
				Производитель
				<select v-model="filters.manufacturer">
					<option value="">Все</option>
					<option v-for="m in manufacturers" :key="m.id" :value="m.id">
						{{ m.name }}
					</option>
				</select>
			</label>
			<label>
				Размер
				<select v-model="filters.size">
					<option value="">Все размеры</option>
					<option v-for="s in sizes" :key="s.id" :value="s.id">
						{{ sizeLabel(s.value) }}
					</option>
				</select>
			</label>
			<label>
				Сортировка
				<select v-model="filters.sort">
					<option value="name">По названию</option>
					<option value="price_asc">Сначала дешевле</option>
					<option value="price_desc">Сначала дороже</option>
					<option value="stock_desc">По наличию</option>
				</select>
			</label>
			<div class="shop-actions">
				<button class="shop-btn">Применить</button>
				<button type="button" class="shop-btn shop-outline" @click="clear">Сбросить</button>
			</div>
		</form>
		<ShopErrors :errors="$page.props.errors" />
		<div class="shop-section-title">
			<h2>Товары</h2>
			<span class="shop-legend">
				<i></i>
				Остаток ≤ 3 пар
			</span>
		</div>
		<div v-if="products.data.length" class="shop-grid">
			<ProductCard
				v-for="p in products.data"
				:key="p.id"
				:product="p"
				:authenticated="!!user"
			/>
		</div>
		<div v-else class="shop-empty">По заданным условиям товары не найдены.</div>
		<Pagination :paginator="products" />
	</ShopLayout>
</template>
