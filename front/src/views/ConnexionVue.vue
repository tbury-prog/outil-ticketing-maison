<script setup lang="ts">
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { erreursValidation, messageErreur } from '@/api/client'
import { useSessionStore } from '@/stores/session'

const session = useSessionStore()
const router = useRouter()
const route = useRoute()

const email = ref('')
const motDePasse = ref('')
const erreur = ref('')
const envoi = ref(false)

async function connecter(): Promise<void> {
	envoi.value = true
	erreur.value = ''
	try {
		await session.connecter(email.value, motDePasse.value)
		const retour =
			typeof route.query.retour === 'string' && route.query.retour.startsWith('/')
				? route.query.retour
				: '/kanban'
		await router.push(retour)
	} catch (e) {
		const erreurs = erreursValidation(e)
		erreur.value = erreurs ? 'E-mail ou mot de passe incorrect.' : messageErreur(e)
	} finally {
		envoi.value = false
	}
}
</script>

<template>
	<div class="page">
		<form class="panneau carte" @submit.prevent="connecter">
			<div class="logo">
				<span class="carre" aria-hidden="true">T</span>
				<h1>Tickets</h1>
			</div>
			<p class="sous-titre">Connexion de l'équipe</p>

			<label class="libelle" for="email">E-mail</label>
			<input
				id="email"
				v-model="email"
				class="champ"
				type="email"
				autocomplete="username"
				required
				autofocus
			/>

			<label class="libelle" for="mot-de-passe">Mot de passe</label>
			<input
				id="mot-de-passe"
				v-model="motDePasse"
				class="champ"
				type="password"
				autocomplete="current-password"
				required
			/>

			<p v-if="erreur" class="erreur-champ" role="alert">{{ erreur }}</p>

			<button type="submit" class="bouton bouton-primaire" :disabled="envoi">
				Se connecter
			</button>
		</form>
	</div>
</template>

<style scoped>
.page {
	display: flex;
	align-items: center;
	justify-content: center;
	min-height: 100vh;
	padding: 16px;
}
.carte {
	display: flex;
	flex-direction: column;
	width: 100%;
	max-width: 380px;
	padding: 32px;
}
.logo {
	display: flex;
	align-items: center;
	gap: 10px;
}
.carre {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	width: 34px;
	height: 34px;
	border-radius: 8px;
	background: var(--primaire);
	color: #fff;
	font-weight: 700;
}
h1 {
	font-size: 22px;
}
.sous-titre {
	margin-bottom: 20px;
}
.champ {
	margin-bottom: 16px;
}
.bouton {
	margin-top: 4px;
}
</style>
