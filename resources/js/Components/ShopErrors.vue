<script setup>
defineProps({ errors: {
		type: Object,
		default: () => ({})
	} });
</script>

<template>
	<div v-if="Object.keys(errors).length" class="shop-errors" role="alert">
		<div v-for="(error,key) in errors" :key="key">{{ error }}</div>
	</div>
</template>
