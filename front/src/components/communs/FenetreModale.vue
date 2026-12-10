<script setup lang="ts">
// Fenêtre modale accessible : rôle dialog, focus placé dans la fenêtre puis
// rendu à l'élément d'origine, fermeture par Échap.
import { nextTick, onBeforeUnmount, onMounted, ref, useId } from 'vue'

defineProps<{ titre: string; large?: boolean }>()
const emit = defineEmits<{ fermer: [] }>()

const fenetre = ref<HTMLElement | null>(null)
const idTitre = useId()
let focusPrecedent: HTMLElement | null = null

function surTouche(evenement: KeyboardEvent): void {
	if (evenement.key === 'Escape') emit('fermer')
}

onMounted(async () => {
	focusPrecedent = document.activeElement as HTMLElement | null
	document.addEventListener('keydown', surTouche)
	await nextTick()
	const premier = fenetre.value?.querySelector<HTMLElement>(
		'[autofocus], input, select, textarea, button:not(.fermer)',
	)
	;(premier ?? fenetre.value)?.focus()
})

onBeforeUnmount(() => {
	document.removeEventListener('keydown', surTouche)
	focusPrecedent?.focus()
})
</script>

<template>
	<Teleport to="body">
		<div class="voile" @mousedown.self="emit('fermer')">
			<div
				ref="fenetre"
				class="fenetre panneau"
				:class="{ large }"
				role="dialog"
				aria-modal="true"
				:aria-labelledby="idTitre"
				tabindex="-1"
			>
				<header class="entete">
					<h2 :id="idTitre">{{ titre }}</h2>
					<button
						type="button"
						class="bouton bouton-icone fermer"
						aria-label="Fermer"
						@click="emit('fermer')"
					>
						<svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true">
							<path
								d="M3 3l10 10M13 3L3 13"
								stroke="currentColor"
								stroke-width="1.8"
								stroke-linecap="round"
							/>
						</svg>
					</button>
				</header>
				<slot />
			</div>
		</div>
	</Teleport>
</template>

<style scoped>
.voile {
	position: fixed;
	inset: 0;
	z-index: 50;
	display: flex;
	align-items: flex-start;
	justify-content: center;
	padding: 6vh 16px;
	overflow-y: auto;
	background: rgb(17 24 39 / 45%);
}
.fenetre {
	width: 100%;
	max-width: 480px;
	padding: 20px 24px 24px;
}
.fenetre.large {
	max-width: 720px;
}
.entete {
	display: flex;
	align-items: center;
	justify-content: space-between;
	margin-bottom: 16px;
}
.entete h2 {
	font-size: 18px;
}
.fermer {
	border: none;
}
</style>
