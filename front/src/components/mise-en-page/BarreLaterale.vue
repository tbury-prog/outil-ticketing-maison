<script setup lang="ts">
// Barre latérale de 232 px (§ 12.0) : Espace équipe, puis Administration pour les admins.
import { computed } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { useSessionStore } from '@/stores/session'

const session = useSessionStore()
const router = useRouter()
const route = useRoute()

/** Sur le détail d'un ticket, la vue d'origine (Kanban par défaut) reste en surbrillance. */
const origineTicket = computed(() => {
	if (route.name !== 'ticket') return null
	const precedente = window.history.state?.back as string | undefined
	return precedente?.startsWith('/liste') ? 'liste' : 'kanban'
})

async function deconnecter(): Promise<void> {
	await session.deconnecter()
	await router.push({ name: 'connexion' })
}
</script>

<template>
	<aside class="barre">
		<div class="logo">
			<span class="carre" aria-hidden="true">T</span>
			<span>
				<strong>Tickets</strong>
				<span class="equipe">Équipe dev</span>
			</span>
		</div>

		<nav aria-label="Navigation principale">
			<p class="section">Espace équipe</p>
			<RouterLink
				:to="{ name: 'kanban' }"
				class="lien"
				:class="{ 'router-link-active': origineTicket === 'kanban' }"
				>Kanban</RouterLink
			>
			<RouterLink
				:to="{ name: 'liste' }"
				class="lien"
				:class="{ 'router-link-active': origineTicket === 'liste' }"
				>Liste</RouterLink
			>
			<RouterLink :to="{ name: 'statistiques' }" class="lien">Statistiques</RouterLink>

			<template v-if="session.estAdmin">
				<p class="section">Administration</p>
				<RouterLink :to="{ name: 'administration' }" class="lien">Paramètres</RouterLink>
			</template>
		</nav>

		<div v-if="session.utilisateur" class="compte">
			<span class="nom">{{ session.utilisateur.nom }}</span>
			<RouterLink :to="{ name: 'mon-compte' }" class="lien-compte"
				>Mon mot de passe</RouterLink
			>
			<button type="button" class="bouton deconnexion" @click="deconnecter">
				Se déconnecter
			</button>
		</div>
	</aside>
</template>

<style scoped>
.barre {
	display: flex;
	flex-direction: column;
	width: 232px;
	flex-shrink: 0;
	min-height: 100vh;
	padding: 22px 14px;
	border-right: 1px solid var(--bordure);
	background: var(--surface);
}
.logo {
	display: flex;
	align-items: center;
	gap: 10px;
	padding: 0 8px 22px;
}
.carre {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	width: 30px;
	height: 30px;
	border-radius: 8px;
	background: var(--primaire);
	color: #fff;
	font-weight: 700;
}
.logo strong {
	display: block;
	font-size: 15px;
}
.equipe {
	color: var(--texte-3);
	font-size: 12px;
}
.section {
	margin: 18px 12px 8px;
	color: var(--texte-3);
	font-size: 11px;
	font-weight: 600;
	letter-spacing: 0.06em;
	text-transform: uppercase;
}
.lien {
	display: flex;
	align-items: center;
	min-height: 40px;
	padding: 0 12px;
	border-radius: var(--rayon-champ);
	color: var(--texte-2);
	font-size: 15px;
	text-decoration: none;
}
.lien:hover {
	background: #f3f4f6;
}
.lien.router-link-active {
	background: var(--primaire-fond);
	color: var(--primaire-fonce);
	font-weight: 600;
}
.compte {
	margin-top: auto;
	padding: 16px 8px 0;
	border-top: 1px solid var(--bordure);
}
.nom {
	display: block;
	margin-bottom: 8px;
	color: var(--texte-2);
	font-weight: 500;
}
.lien-compte {
	display: inline-flex;
	align-items: center;
	min-height: 32px;
	margin-bottom: 8px;
	color: var(--texte-2);
	font-size: 14px;
}
.lien-compte.router-link-active {
	color: var(--primaire-fonce);
	font-weight: 600;
}
.deconnexion {
	width: 100%;
}

/* Sur mobile, la barre passe au-dessus du contenu (§ 12.0). */
@media (max-width: 900px) {
	.barre {
		width: 100%;
		min-height: 0;
		padding: 12px;
		border-right: none;
		border-bottom: 1px solid var(--bordure);
	}
	nav {
		display: flex;
		flex-wrap: wrap;
		align-items: center;
		gap: 4px;
	}
	.section {
		display: none;
	}
	.logo {
		padding-bottom: 12px;
	}
	.compte {
		display: flex;
		align-items: center;
		justify-content: space-between;
		margin-top: 12px;
		padding-top: 12px;
	}
	.deconnexion {
		width: auto;
	}
}
</style>
