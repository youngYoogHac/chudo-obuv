<script setup>
import { Link } from '@inertiajs/vue3';

const props = defineProps({
	paginator: {
		type: Object,
		required: true
	},
});
// Laravel includes previous/next labels in the first and last link.
// Render our own Russian text rather than injecting HTML from the server.

function label(link, index) {
	if (index === 0)
		return '← Назад';
	if (index === props.paginator.links.length - 1)
		return 'Вперёд →';
	return link.label;
}
</script>

<template>
	<div v-if="paginator.total > 0" class="shop-pagination">
		<p class="shop-pagination-info">
			Показано {{ paginator.from }}–{{ paginator.to }} из {{ paginator.total }}
		</p>
		<nav
			v-if="paginator.last_page > 1"
			class="shop-pagination-links"
			aria-label="Страницы результатов"
		>
			<template v-for="(link, index) in paginator.links" :key="index">
				<span
					v-if="link.active"
					class="shop-page-link is-current"
					aria-current="page"
				>
					{{ label(link, index) }}
				</span>
				<Link v-else-if="link.url" :href="link.url" class="shop-page-link">
					{{ label(link, index) }}
				</Link>
				<span v-else class="shop-page-link is-disabled" aria-disabled="true">
					{{ label(link, index) }}
				</span>
			</template>
		</nav>
	</div>
</template>
