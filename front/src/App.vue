<script setup lang="ts">
import { computed } from 'vue'
import { RouterView, useRoute } from 'vue-router'
import ZoneNotifications from '@/components/communs/ZoneNotifications.vue'
import BarreLaterale from '@/components/mise-en-page/BarreLaterale.vue'

const route = useRoute()
const avecBarre = computed(() => route.meta.public !== true)
</script>

<template>
	<div class="application" :class="{ 'avec-barre': avecBarre }">
		<BarreLaterale v-if="avecBarre" />
		<main class="contenu">
			<RouterView />
		</main>
	</div>
	<ZoneNotifications />
</template>

<style scoped>
.avec-barre {
	display: flex;
	min-height: 100vh;
}
.contenu {
	flex: 1;
	min-width: 0;
}
.avec-barre .contenu {
	/* Marges du contenu : 28 px × 32 px (§ 12.0). */
	padding: 28px 32px;
}
@media (max-width: 900px) {
	.avec-barre {
		flex-direction: column;
	}
	.avec-barre .contenu {
		padding: 20px 16px;
	}
}
</style>
