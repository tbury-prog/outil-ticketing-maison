<script setup lang="ts">
import { useNotificationsStore } from '@/stores/notifications'

const notifications = useNotificationsStore()
</script>

<template>
	<div class="zone" aria-live="polite" role="status">
		<div v-for="n in notifications.liste" :key="n.id" class="notification" :class="n.type">
			<span>{{ n.message }}</span>
			<button
				type="button"
				class="bouton bouton-icone"
				aria-label="Fermer le message"
				@click="notifications.retirer(n.id)"
			>
				×
			</button>
		</div>
	</div>
</template>

<style scoped>
.zone {
	position: fixed;
	right: 24px;
	bottom: 24px;
	z-index: 60;
	display: flex;
	flex-direction: column;
	gap: 8px;
	max-width: min(420px, calc(100vw - 48px));
}
.notification {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 12px;
	padding: 4px 4px 4px 16px;
	border-radius: var(--rayon-champ);
	box-shadow: 0 4px 16px rgb(17 24 39 / 15%);
	color: #fff;
	font-weight: 500;
}
.notification .bouton {
	border: none;
	background: transparent;
	color: inherit;
	font-size: 18px;
}
.succes {
	background: #065f46;
}
.erreur {
	background: #991b1b;
}
</style>
