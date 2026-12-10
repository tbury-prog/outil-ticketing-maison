<script setup lang="ts">
// Changer son propre mot de passe (§ 12.7) : utile après le mot de passe
// généré par un administrateur à la création du compte.
import { ref } from 'vue'
import { changerMonMotDePasse } from '@/api/administration'
import { erreursValidation, messageErreur } from '@/api/client'
import { useNotificationsStore } from '@/stores/notifications'

const notifications = useNotificationsStore()

const actuel = ref('')
const nouveau = ref('')
const confirmation = ref('')
const erreurs = ref<Record<string, string[]>>({})
const envoi = ref(false)

async function enregistrer(): Promise<void> {
	erreurs.value = {}
	if (nouveau.value !== confirmation.value) {
		erreurs.value = {
			mot_de_passe: ['La confirmation ne correspond pas au nouveau mot de passe.'],
		}
		return
	}
	envoi.value = true
	try {
		await changerMonMotDePasse(actuel.value, nouveau.value, confirmation.value)
		actuel.value = nouveau.value = confirmation.value = ''
		notifications.succes('Mot de passe modifié.')
	} catch (erreur) {
		erreurs.value = erreursValidation(erreur) ?? {}
		if (!Object.keys(erreurs.value).length) notifications.erreur(messageErreur(erreur))
	} finally {
		envoi.value = false
	}
}
</script>

<template>
	<div>
		<header class="entete-page">
			<div>
				<h1>Mon mot de passe</h1>
				<p class="sous-titre">12 caractères au minimum, différent de l'actuel</p>
			</div>
		</header>
		<form class="panneau formulaire" @submit.prevent="enregistrer">
			<label class="libelle" for="mdp-actuel">Mot de passe actuel</label>
			<input
				id="mdp-actuel"
				v-model="actuel"
				class="champ"
				type="password"
				autocomplete="current-password"
				required
			/>
			<p v-if="erreurs.mot_de_passe_actuel" class="erreur-champ">
				{{ erreurs.mot_de_passe_actuel[0] }}
			</p>

			<label class="libelle espace" for="mdp-nouveau">Nouveau mot de passe</label>
			<input
				id="mdp-nouveau"
				v-model="nouveau"
				class="champ"
				type="password"
				autocomplete="new-password"
				minlength="12"
				required
			/>

			<label class="libelle espace" for="mdp-confirmation">Confirmation</label>
			<input
				id="mdp-confirmation"
				v-model="confirmation"
				class="champ"
				type="password"
				autocomplete="new-password"
				minlength="12"
				required
			/>
			<p v-if="erreurs.mot_de_passe" class="erreur-champ">{{ erreurs.mot_de_passe[0] }}</p>

			<div class="actions pied">
				<button type="submit" class="bouton bouton-primaire" :disabled="envoi">
					Enregistrer
				</button>
			</div>
		</form>
	</div>
</template>

<style scoped>
.formulaire {
	max-width: 460px;
	padding: 20px 22px;
}
.espace {
	margin-top: 14px;
}
.pied {
	justify-content: flex-end;
	margin-top: 20px;
}
</style>
