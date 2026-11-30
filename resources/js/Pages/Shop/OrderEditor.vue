<script setup>
import { computed, ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import ShopLayout from '@/Layouts/ShopLayout.vue';
import ShopErrors from '@/Components/ShopErrors.vue';
import { money, sizeLabel } from '@/shop';

const props = defineProps({
	order: Object,
	stocks: Array,
	clients: Array
});
const form = useForm({
	user_id: props.order?.user_id ?? '',
	items: props.order?.items.map(i => ({
		stock_item_id: i.stock_item_id,
		quantity: i.quantity
	}))
		?? []
});
const selected = ref('');
const search = ref('');
const qty = ref(1);
const stock = id => props.stocks.find(s => s.id === Number(id));
const available = computed(() =>
	props.stocks.filter(
		s => s.quantity > 0
			&& !form.items.some(i => i.stock_item_id === s.id)
			&& (!search.value
				|| s.product.name.toLowerCase().includes(search.value.toLowerCase()))
	)
);
const price = id => props.order?.items.find(i => i.stock_item_id === id)?.unit_price
	?? stock(id)?.product.price
	?? 0;
const total = computed(() =>
	form.items.reduce((a, i) => a + price(i.stock_item_id) * i.quantity, 0)
);

function add() {
	if (
		!selected.value
		|| qty.value < 1
		|| qty.value > stock(selected.value).quantity
		|| form.items.some(i => i.stock_item_id === Number(selected.value))
	) {
		return;
	}
	form.items.push({
		stock_item_id: Number(selected.value),
		quantity: qty.value
	});
	selected.value = '';
	qty.value = 1;
}

function submit() {
	props.order ? form.put('/orders/' + props.order.id) : form.post('/orders');
}
</script>

<template>
	<ShopLayout :title="order?'Редактирование заказа №'+order.id:'Новый заказ'">
		<template #actions>
			<Link href="/orders" class="shop-btn shop-outline">Отмена</Link>
		</template>
		<ShopErrors :errors="form.errors" />
		<form @submit.prevent="submit" class="shop-panel shop-form">
			<label>
				Клиент
				<select v-model="form.user_id" required>
					<option value="" disabled>Выберите клиента</option>
					<option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option>
				</select>
			</label>
			<div class="shop-divider"></div>
			<h2>Добавление товарной позиции</h2>
			<div class="shop-filter">
				<label>
					Поиск модели
					<input
						v-model="search"
						placeholder="Введите название"
						@input="selected=''"
					/>
				</label>
				<label>
					Модель и размер
					<select v-model="selected" @change="qty=1">
						<option value="">Выберите позицию</option>
						<option v-for="s in available" :key="s.id" :value="s.id">
							{{ s.product.name }} / {{ sizeLabel(s.size.value) }} /
							{{ s.quantity }} шт.
						</option>
					</select>
				</label>
				<label>
					Количество
					<input
						type="number"
						v-model.number="qty"
						min="1"
						:max="stock(selected)?.quantity??1"
					/>
				</label>
				<button
					type="button"
					class="shop-btn"
					:disabled="!selected"
					@click="add"
				>
					Добавить
				</button>
			</div>
			<div class="shop-table-wrap">
				<table class="shop-table">
					<thead>
						<tr>
							<th>Модель</th>
							<th>Размер</th>
							<th>Количество</th>
							<th>Цена</th>
							<th>Сумма</th>
							<th></th>
						</tr>
					</thead>
					<tbody>
						<tr v-for="(i,index) in form.items" :key="i.stock_item_id">
							<td>{{ stock(i.stock_item_id)?.product.name }}</td>
							<td>{{ sizeLabel(stock(i.stock_item_id)?.size.value) }}</td>
							<td>
								<input
									v-model.number="i.quantity"
									required
									type="number"
									min="1"
									:max="stock(i.stock_item_id)?.quantity"
									aria-label="Количество"
								/>
							</td>
							<td>{{ money(price(i.stock_item_id)) }}</td>
							<td>{{ money(price(i.stock_item_id)*i.quantity) }}</td>
							<td>
								<button
									type="button"
									class="shop-btn shop-danger"
									@click="form.items.splice(index,1)"
								>
									Удалить
								</button>
							</td>
						</tr>
					</tbody>
				</table>
			</div>
			<p v-if="!form.items.length" class="shop-meta">Добавьте хотя бы одну позицию.</p>
			<div class="shop-total">
				<span>Итого</span>
				<strong>{{ money(total) }}</strong>
			</div>
			<button class="shop-btn" :disabled="form.processing||!form.items.length">
				{{ order?'Сохранить изменения':'Оформить заказ' }}
			</button>
		</form>
	</ShopLayout>
</template>
