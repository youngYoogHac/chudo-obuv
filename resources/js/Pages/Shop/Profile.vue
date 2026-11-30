<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3';
import ShopLayout from '@/Layouts/ShopLayout.vue';
import ShopErrors from '@/Components/ShopErrors.vue';

const user = usePage().props.auth.user;
const form = useForm({
	last_name: user.last_name,
	first_name: user.first_name,
	patronymic: user.patronymic ?? '',
	login: user.login,
	email: user.email,
	phone: user.phone ?? ''
});
const password = useForm({
	current_password: '',
	password: '',
	password_confirmation: ''
});

function updatePassword() {
	password.put('/password', {
		preserveScroll: true,
		errorBag: 'updatePassword',
		onSuccess: () => password.reset()
	});
}
</script>

<template>
	<ShopLayout title="Личный кабинет">
		<div class="shop-profile-grid">
			<form
				class="shop-panel shop-form"
				@submit.prevent="form.patch('/profile',{preserveScroll:true})"
			>
				<h2>Личные данные</h2>
				<ShopErrors :errors="form.errors" />
				<label>
					Фамилия
					<input v-model="form.last_name" required />
				</label>
				<label>
					Имя
					<input v-model="form.first_name" required />
				</label>
				<label>
					Отчество
					<input v-model="form.patronymic" />
				</label>
				<label>
					Логин
					<input v-model="form.login" required />
				</label>
				<label>
					Электронная почта
					<input v-model="form.email" type="email" required />
				</label>
				<label>
					Телефон
					<input v-model="form.phone" type="tel" placeholder="+7 (900) 000-00-00" />
				</label>
				<button class="shop-btn" :disabled="form.processing">Сохранить данные</button>
				<p v-if="form.recentlySuccessful" class="shop-success">Данные сохранены</p>
			</form>
			<div class="shop-form">
				<form class="shop-panel shop-form" @submit.prevent="updatePassword">
					<h2>Изменение пароля</h2>
					<ShopErrors :errors="password.errors" />
					<label>
						Текущий пароль
						<input
							v-model="password.current_password"
							type="password"
							autocomplete="current-password"
							required
						/>
					</label>
					<label>
						Новый пароль
						<input
							v-model="password.password"
							type="password"
							autocomplete="new-password"
							required
						/>
					</label>
					<label>
						Повторите пароль
						<input
							v-model="password.password_confirmation"
							type="password"
							autocomplete="new-password"
							required
						/>
					</label>
					<button class="shop-btn" :disabled="password.processing">
						Изменить пароль
					</button>
					<p v-if="password.recentlySuccessful" class="shop-success">Пароль изменён</p>
				</form>
				<div class="shop-panel shop-form">
					<h2>Мои покупки</h2>
					<Link href="/cart" class="shop-btn shop-outline">Открыть корзину</Link>
					<Link href="/orders" class="shop-btn shop-outline">
						История заказов / заказы
					</Link>
				</div>
			</div>
		</div>
	</ShopLayout>
</template>
