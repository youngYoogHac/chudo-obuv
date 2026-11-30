<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ShopLayout from '@/Layouts/ShopLayout.vue';
import { money, sizeLabel, dateLabel } from '@/shop';

const props = defineProps({ order: Object });
const user = computed(() => usePage().props.auth.user);

function remove() {
	if (confirm('Удалить заказ и вернуть товар на склад?')) {
		router.delete('/orders/' + props.order.id);
	}
}
</script>

<template>
	<ShopLayout :title="'Заказ №'+order.id">
		<template #actions>
			<Link href="/orders" class="shop-btn shop-outline">К списку заказов</Link>
		</template>
		<div class="shop-panel shop-order-info">
			<div>
				<span>Клиент</span>
				<strong>{{ order.client_name }}</strong>
			</div>
			<div>
				<span>Дата заказа</span>
				<strong>{{ dateLabel(order.ordered_at) }}</strong>
			</div>
			<div>
				<span>Сумма заказа</span>
				<strong>{{ money(order.total) }}</strong>
			</div>
		</div>
		<div class="shop-panel shop-table-wrap">
			<h2>Состав заказа</h2>
			<table class="shop-table">
				<thead>
					<tr>
						<th>Модель</th>
						<th>Размер</th>
						<th>Количество</th>
						<th>Цена за пару</th>
						<th>Сумма</th>
					</tr>
				</thead>
				<tbody>
					<tr v-for="i in order.items" :key="i.id">
						<td>{{ i.stock_item.product.name }}</td>
						<td>{{ sizeLabel(i.stock_item.size.value) }}</td>
						<td>{{ i.quantity }}</td>
						<td>{{ money(i.unit_price) }}</td>
						<td>{{ money(i.quantity*i.unit_price) }}</td>
					</tr>
				</tbody>
			</table>
			<div class="shop-total">
				<span>Итого</span>
				<strong>{{ money(order.total) }}</strong>
			</div>
		</div>
		<div class="shop-actions shop-spaced">
			<Link
				v-if="user.role==='admin'"
				:href="'/orders/'+order.id+'/edit'"
				class="shop-btn"
			>
				Редактировать
			</Link>
			<button
				v-if="['admin','manager'].includes(user.role)"
				class="shop-btn shop-danger"
				@click="remove"
			>
				Удалить заказ
			</button>
		</div>
	</ShopLayout>
</template>
