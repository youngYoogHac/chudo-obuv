<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import ShopLayout from '@/Layouts/ShopLayout.vue';
import ShopErrors from '@/Components/ShopErrors.vue';

defineProps({ status: String });
const form = useForm({ email: '' });
</script>

<template>
	<ShopLayout title="Восстановление пароля">
		<form
			class="shop-panel shop-auth shop-form"
			@submit.prevent="form.post('/forgot-password')"
		>
			<h2>Сброс пароля</h2>
			<p>Укажите электронную почту вашего аккаунта.</p>
			<p v-if="status" class="shop-success">Ссылка для сброса пароля отправлена.</p>
			<ShopErrors :errors="form.errors" />
			<label>
				Email
				<input
					v-model="form.email"
					type="email"
					required
					autofocus
				/>
			</label>
			<button class="shop-btn" :disabled="form.processing">Отправить ссылку</button>
			<Link href="/login" class="shop-link">Вернуться ко входу</Link>
		</form>
	</ShopLayout>
</template>
