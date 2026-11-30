<script setup>
import { useForm } from '@inertiajs/vue3';
import ShopLayout from '@/Layouts/ShopLayout.vue';
import ShopErrors from '@/Components/ShopErrors.vue';

const props = defineProps({
	email: String,
	token: String
});
const form = useForm({
	email: props.email,
	token: props.token,
	password: '',
	password_confirmation: ''
});
</script>

<template>
	<ShopLayout title="Новый пароль">
		<form
			class="shop-panel shop-auth shop-form"
			@submit.prevent="form.post('/reset-password')"
		>
			<h2>Установите новый пароль</h2>
			<ShopErrors :errors="form.errors" />
			<label>
				Email
				<input v-model="form.email" type="email" required />
			</label>
			<label>
				Пароль
				<input
					v-model="form.password"
					type="password"
					required
					autocomplete="new-password"
				/>
			</label>
			<label>
				Повторите пароль
				<input
					v-model="form.password_confirmation"
					type="password"
					required
					autocomplete="new-password"
				/>
			</label>
			<button class="shop-btn" :disabled="form.processing">Сохранить пароль</button>
		</form>
	</ShopLayout>
</template>
