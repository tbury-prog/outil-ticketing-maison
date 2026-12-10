<script setup lang="ts">
// Affiche une seule fois un mot de passe, une clé d'API ou un secret de webhook
// (§ 8.2 et § 18.5) : seul un hachage (ou une version chiffrée) est conservé.
import { ref } from 'vue'
import FenetreModale from '@/components/communs/FenetreModale.vue'

const props = defineProps<{ titre: string; libelle: string; valeur: string; consigne: string }>()
const emit = defineEmits<{ fermer: [] }>()

const copie = ref(false)

async function copier(): Promise<void> {
	try {
		await navigator.clipboard.writeText(props.valeur)
		copie.value = true
	} catch {
		copie.value = false
	}
}
</script>

<template>
	<FenetreModale :titre="titre" @fermer="emit('fermer')">
		<p class="avertissement" role="note">
			Copiez-le maintenant : il ne sera plus jamais affiché. {{ consigne }}
		</p>
		<label class="libelle" for="valeur-secrete">{{ libelle }}</label>
		<div class="ligne">
			<input
				id="valeur-secrete"
				class="champ valeur"
				:value="valeur"
				readonly
				spellcheck="false"
				@focus="($event.target as HTMLInputElement).select()"
			/>
			<button type="button" class="bouton" @click="copier">
				{{ copie ? 'Copié' : 'Copier' }}
			</button>
		</div>
		<p class="visuellement-cache" aria-live="polite">
			{{ copie ? 'Copié dans le presse-papiers' : '' }}
		</p>
		<div class="actions pied">
			<button type="button" class="bouton bouton-primaire" @click="emit('fermer')">
				J'ai copié la valeur
			</button>
		</div>
	</FenetreModale>
</template>

<style scoped>
.avertissement {
	margin: 0 0 16px;
	padding: 10px 12px;
	border-radius: var(--rayon-champ);
	background: #fffbeb;
	color: #92400e;
}
.ligne {
	display: flex;
	gap: 8px;
}
.valeur {
	font-family: ui-monospace, 'Cascadia Mono', Consolas, monospace;
}
.pied {
	justify-content: flex-end;
	margin-top: 20px;
}
</style>
