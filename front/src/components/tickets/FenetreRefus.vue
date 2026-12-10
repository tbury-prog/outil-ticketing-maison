<script setup lang="ts">
// Un passage à « Refusé » exige un commentaire public expliquant le refus (§ 6.1).
import { ref } from 'vue'
import FenetreModale from '@/components/communs/FenetreModale.vue'

defineProps<{ reference: string }>()
const emit = defineEmits<{ confirmer: [commentaire: string]; annuler: [] }>()

const commentaire = ref('')
const erreur = ref('')

function confirmer(): void {
	if (!commentaire.value.trim()) {
		erreur.value = 'Expliquez le refus au demandeur.'
		return
	}
	emit('confirmer', commentaire.value.trim())
}
</script>

<template>
	<FenetreModale :titre="`Refuser ${reference}`" @fermer="emit('annuler')">
		<form @submit.prevent="confirmer">
			<label class="libelle" for="commentaire-refus"
				>Commentaire public (visible par le demandeur)</label
			>
			<textarea
				id="commentaire-refus"
				v-model="commentaire"
				class="champ"
				rows="4"
				maxlength="10000"
				placeholder="Pourquoi cette demande n'est pas retenue…"
				:aria-invalid="!!erreur"
				aria-describedby="erreur-refus"
			></textarea>
			<p v-if="erreur" id="erreur-refus" class="erreur-champ">{{ erreur }}</p>
			<div class="actions pied">
				<button type="button" class="bouton" @click="emit('annuler')">Annuler</button>
				<button type="submit" class="bouton bouton-danger">Refuser le ticket</button>
			</div>
		</form>
	</FenetreModale>
</template>

<style scoped>
.pied {
	justify-content: flex-end;
	margin-top: 16px;
}
</style>
