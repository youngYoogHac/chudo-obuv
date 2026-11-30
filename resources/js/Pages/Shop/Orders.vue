<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import Pagination from '@/Components/Pagination.vue';
import ShopLayout from '@/Layouts/ShopLayout.vue';
import ShopErrors from '@/Components/ShopErrors.vue';
import { money, dateLabel } from '@/shop';

defineProps({ orders: Object });
const user = computed(() => usePage().props.auth.user);
const staff = computed(() => ['admin', 'manager'].includes(user.value.role));

function remove(o) {
	if (confirm('Удалить заказ №' + o.id + '? Товары будут возвращены в остатки.')) {
		router.delete('/orders/' + o.id);
	}
}
</script>

<template>
	<ShopLayout :title="staff?'Управление заказами':'История заказов'">
		<template #actions>
			<Link v-if="staff" href="/orders/create" class="shop-btn">+ Новый заказ</Link>
			<Link v-else href="/" class="shop-btn">В каталог</Link>
		</template>
		<ShopErrors :errors="$page.props.errors" />
		<div v-if="orders.data.length" class="shop-panel shop-table-wrap">
			<table class="shop-table">
				<thead>
					<tr>
						<th>№ заказа</th>
						<th>Дата</th>
						<th>ФИО клиента</th>
						<th>Позиций</th>
						<th>Итого</th>
						<th>Действия</th>
					</tr>
				</thead>
				<tbody>
					<tr v-for="o in orders.data" :key="o.id">
						<td>#{{ o.id }}</td>
						<td>{{ dateLabel(o.ordered_at) }}</td>
						<td>{{ o.client_name }}</td>
						<td>{{ o.items_count }}</td>
						<td>{{ money(o.total) }}</td>
						<td>
							<div class="shop-actions">
								<Link :href="'/orders/'+o.id" class="shop-btn shop-outline">
									Открыть
								</Link>
								<Link
									v-if="user.role==='admin'"
									:href="'/orders/'+o.id+'/edit'"
									class="shop-btn shop-outline"
								>
									Изменить
								</Link>
								<button
									v-if="staff"
									class="shop-btn shop-danger"
									@click="remove(o)"
								>
									Удалить
								</button>
							</div>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
		<div v-else class="shop-empty">Заказов пока нет.</div>
		<Pagination :paginator="orders" />
	</ShopLayout>
</template>
