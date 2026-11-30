<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import ShopLayout from '@/Layouts/ShopLayout.vue';
import ShopErrors from '@/Components/ShopErrors.vue';

defineProps({
	canResetPassword: Boolean,
	status: String
});
const form = useForm({
	identifier: '',
	password: '',
	remember: false
});

function submit() {
	form.post('/login', { onFinish: () => form.reset('password') });
}
</script>

<template>
	<ShopLayout title="Вход в систему">
		<form class="shop-panel shop-auth shop-form" @submit.prevent="submit">
			<h2>Добро пожаловать</h2>
			<p class="shop-meta">Войдите, чтобы выбрать обувь и оформить заказ.</p>
			<p v-if="status" class="shop-success">{{ status }}</p>
			<ShopErrors :errors="form.errors" />
			<label>
				Логин, телефон или email
				<input
					v-model="form.identifier"
					required
					autofocus
					autocomplete="username"
				/>
			</label>
			<label>
				Пароль
				<input
					v-model="form.password"
					type="password"
					required
					autocomplete="current-password"
				/>
			</label>
			<label class="shop-checkbox">
				<input type="checkbox" v-model="form.remember" />
				Запомнить меня
			</label>
			<button class="shop-btn" :disabled="form.processing">Войти</button>
			<Link v-if="canResetPassword" href="/forgot-password" class="shop-link">
				Забыли пароль?
			</Link>
			<Link href="/" class="shop-link">Продолжить как гость</Link>
		</form>
	</ShopLayout>
</template>
