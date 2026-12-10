<script setup lang="ts">
// Barre latérale de 232 px (§ 12.0) : Espace équipe, puis Administration pour les admins.
// Repliable : il ne reste que les icônes, et le contenu prend la place libérée.
import { computed, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import AvatarInitiales from '@/components/communs/AvatarInitiales.vue'
import { useSessionStore } from '@/stores/session'

/** Préférence conservée d'une visite à l'autre. */
const CLE_STOCKAGE = 'tickets.barre-repliee'

/** Tracés des icônes (grille 24 × 24, trait de 1,8). */
const ICONES = {
	kanban: 'M4 4h4v16H4zM10 4h4v10h-4zM16 4h4v13h-4z',
	liste: 'M9 6h11M9 12h11M9 18h11M4.5 6h.01M4.5 12h.01M4.5 18h.01',
	statistiques: 'M4 20h16M7 16v-5M12 16V6M17 16v-8',
	parametres: 'M4 7h9M17 7h3M15 5v4M4 17h3M11 17h9M9 15v4',
	motDePasse: 'M7 11V8a5 5 0 0 1 10 0v3M5 11h14v9H5zM12 15v2',
	deconnexion: 'M14 4h5v16h-5M10 8l-4 4 4 4M6 12h10',
	replier: 'M15 6l-6 6 6 6',
	deplier: 'M9 6l6 6-6 6',
} as const

const session = useSessionStore()
const router = useRouter()
const route = useRoute()

const repliee = ref(localStorage.getItem(CLE_STOCKAGE) === '1')
watch(repliee, (valeur) => localStorage.setItem(CLE_STOCKAGE, valeur ? '1' : '0'))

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
	<aside class="barre" :class="{ repliee }">
		<!-- Languette sur le bord droit, en haut : replie ou déplie la barre. -->
		<button
			type="button"
			class="languette"
			:aria-expanded="!repliee"
			:aria-label="repliee ? 'Déplier le menu' : 'Replier le menu'"
			:title="repliee ? 'Déplier le menu' : 'Replier le menu'"
			@click="repliee = !repliee"
		>
			<svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true">
				<path :d="repliee ? ICONES.deplier : ICONES.replier" />
			</svg>
		</button>

		<div class="defilement">
			<div class="logo">
				<span class="carre" aria-hidden="true">T</span>
				<span class="texte-logo">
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
					:title="repliee ? 'Kanban' : undefined"
				>
					<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true">
						<path :d="ICONES.kanban" />
					</svg>
					<span class="libelle-lien">Kanban</span>
				</RouterLink>
				<RouterLink
					:to="{ name: 'liste' }"
					class="lien"
					:class="{ 'router-link-active': origineTicket === 'liste' }"
					:title="repliee ? 'Liste' : undefined"
				>
					<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true">
						<path :d="ICONES.liste" />
					</svg>
					<span class="libelle-lien">Liste</span>
				</RouterLink>
				<RouterLink
					:to="{ name: 'statistiques' }"
					class="lien"
					:title="repliee ? 'Statistiques' : undefined"
				>
					<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true">
						<path :d="ICONES.statistiques" />
					</svg>
					<span class="libelle-lien">Statistiques</span>
				</RouterLink>

				<template v-if="session.estAdmin">
					<p class="section">Administration</p>
					<RouterLink
						:to="{ name: 'administration' }"
						class="lien"
						:title="repliee ? 'Paramètres' : undefined"
					>
						<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true">
							<path :d="ICONES.parametres" />
						</svg>
						<span class="libelle-lien">Paramètres</span>
					</RouterLink>
				</template>
			</nav>

			<div v-if="session.utilisateur" class="compte">
				<div class="identite" :title="repliee ? session.utilisateur.nom : undefined">
					<AvatarInitiales
						:initiales="session.utilisateur.initiales"
						:nom="session.utilisateur.nom"
						:taille="28"
					/>
					<span class="nom">{{ session.utilisateur.nom }}</span>
				</div>
				<RouterLink
					:to="{ name: 'mon-compte' }"
					class="lien lien-compte"
					:title="repliee ? 'Mon mot de passe' : undefined"
				>
					<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true">
						<path :d="ICONES.motDePasse" />
					</svg>
					<span class="libelle-lien">Mon mot de passe</span>
				</RouterLink>
				<button
					type="button"
					class="lien deconnexion"
					:title="repliee ? 'Se déconnecter' : undefined"
					@click="deconnecter"
				>
					<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true">
						<path :d="ICONES.deconnexion" />
					</svg>
					<span class="libelle-lien">Se déconnecter</span>
				</button>
			</div>
		</div>
	</aside>
</template>

<style scoped>
.barre {
	position: sticky;
	top: 0;
	z-index: 5;
	width: 232px;
	flex-shrink: 0;
	height: 100vh;
	border-right: 1px solid var(--bordure);
	background: var(--surface);
	transition: width 0.2s ease;
}
.barre.repliee {
	width: 72px;
}
/* Le défilement est à l'intérieur : la languette peut dépasser du bord. */
.defilement {
	display: flex;
	flex-direction: column;
	height: 100%;
	padding: 22px 14px;
	overflow: hidden auto;
	transition: padding 0.2s ease;
}
.repliee .defilement {
	padding-inline: 12px;
}
.languette {
	position: absolute;
	top: 26px;
	right: -20px;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	width: 20px;
	height: 36px;
	padding: 0;
	border: 1px solid var(--bordure);
	border-left: none;
	border-radius: 0 8px 8px 0;
	background: var(--surface);
	box-shadow: 2px 1px 4px rgb(0 0 0 / 0.06);
	color: var(--texte-3);
	cursor: pointer;
}
.languette:hover {
	color: var(--primaire-fonce);
}
.languette:focus-visible {
	outline: 2px solid var(--primaire);
	outline-offset: 2px;
}
svg {
	flex-shrink: 0;
	fill: none;
	stroke: currentColor;
	stroke-width: 1.8;
	stroke-linecap: round;
	stroke-linejoin: round;
}
.logo {
	display: flex;
	align-items: center;
	gap: 10px;
	padding: 0 0 22px 8px;
}
.carre {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	width: 30px;
	height: 30px;
	flex-shrink: 0;
	border-radius: 8px;
	background: var(--primaire);
	color: #fff;
	font-weight: 700;
}
.texte-logo {
	flex: 1;
	min-width: 0;
	white-space: nowrap;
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
	overflow: hidden;
	color: var(--texte-3);
	font-size: 11px;
	font-weight: 600;
	letter-spacing: 0.06em;
	text-overflow: ellipsis;
	text-transform: uppercase;
	white-space: nowrap;
}
.lien {
	display: flex;
	align-items: center;
	gap: 12px;
	width: 100%;
	min-height: 40px;
	padding: 0 12px;
	border: none;
	border-radius: var(--rayon-champ);
	background: transparent;
	color: var(--texte-2);
	font: inherit;
	font-size: 15px;
	text-align: left;
	text-decoration: none;
	white-space: nowrap;
	cursor: pointer;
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
	display: flex;
	flex-direction: column;
	gap: 2px;
	margin-top: auto;
	padding: 16px 0 0;
	border-top: 1px solid var(--bordure);
}
.identite {
	display: flex;
	align-items: center;
	gap: 10px;
	min-height: 40px;
	padding: 0 8px;
}
.nom {
	overflow: hidden;
	color: var(--texte-2);
	font-weight: 500;
	text-overflow: ellipsis;
	white-space: nowrap;
}
.lien-compte,
.deconnexion {
	font-size: 14px;
}

/* Barre repliée : seulement les icônes, centrées. Les libellés restent lus par
   les lecteurs d'écran, et s'affichent au survol (attribut title). */
.repliee .logo {
	justify-content: center;
	padding-left: 0;
}
.repliee .texte-logo,
.repliee .libelle-lien,
.repliee .nom {
	position: absolute;
	width: 1px;
	height: 1px;
	overflow: hidden;
	clip-path: inset(50%);
	white-space: nowrap;
}
.repliee .section {
	height: 1px;
	margin: 14px 8px;
	background: var(--bordure);
	color: transparent;
}
.repliee .lien,
.repliee .identite {
	justify-content: center;
	padding: 0;
}

/* Sur mobile, la barre passe au-dessus du contenu (§ 12.0) : pas de repli. */
@media (max-width: 900px) {
	.barre,
	.barre.repliee {
		position: static;
		width: 100%;
		height: auto;
		border-right: none;
		border-bottom: 1px solid var(--bordure);
	}
	.defilement,
	.repliee .defilement {
		padding: 12px;
	}
	.languette {
		display: none;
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
	.lien {
		width: auto;
	}
	.logo,
	.repliee .logo {
		justify-content: flex-start;
		padding: 0 0 12px;
	}
	.repliee .texte-logo,
	.repliee .libelle-lien,
	.repliee .nom {
		position: static;
		width: auto;
		height: auto;
		clip-path: none;
	}
	.repliee .lien,
	.repliee .identite {
		justify-content: flex-start;
		padding: 0 12px;
	}
	.compte {
		flex-direction: row;
		flex-wrap: wrap;
		align-items: center;
		margin-top: 12px;
		padding-top: 12px;
	}
}
</style>
