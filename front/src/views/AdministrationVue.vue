<script setup lang="ts">
// Administration (§ 12.7) : un onglet par sujet, chacun avec sa propre URL.
import { RouterLink, RouterView } from 'vue-router'

const ONGLETS = [
	{ nom: 'admin-utilisateurs', libelle: 'Utilisateurs' },
	{ nom: 'admin-referentiels', libelle: 'Applications et catégories' },
	{ nom: 'admin-types', libelle: 'Types de ticket' },
	{ nom: 'admin-services', libelle: "Services et clés d'API" },
	{ nom: 'admin-webhooks', libelle: 'Webhooks' },
] as const
</script>

<template>
	<div>
		<header class="entete-page">
			<div>
				<h1>Administration</h1>
				<p class="sous-titre">Comptes, référentiels et accès des autres applications</p>
			</div>
		</header>
		<nav class="onglets" aria-label="Sections de l'administration">
			<RouterLink v-for="o in ONGLETS" :key="o.nom" :to="{ name: o.nom }" class="onglet">
				{{ o.libelle }}
			</RouterLink>
		</nav>
		<RouterView />
	</div>
</template>

<style scoped>
.onglets {
	display: flex;
	flex-wrap: wrap;
	gap: 4px;
	margin-bottom: 20px;
	border-bottom: 1px solid var(--bordure);
}
.onglet {
	display: inline-flex;
	align-items: center;
	min-height: 40px;
	padding: 0 14px;
	border-bottom: 2px solid transparent;
	color: var(--texte-2);
	font-weight: 500;
	text-decoration: none;
}
.onglet:hover {
	color: var(--texte);
}
.onglet.router-link-active {
	border-bottom-color: var(--primaire);
	color: var(--primaire-fonce);
	font-weight: 600;
}
</style>
