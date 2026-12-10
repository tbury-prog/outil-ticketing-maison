<script setup lang="ts">
// Tableau de bord (§ 10 et § 12.4) : période (6 derniers mois par défaut) et
// application dans l'URL, 4 tuiles, histogramme mensuel, répartition des
// tickets ouverts et tickets ouverts les plus anciens.
import { computed, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { messageErreur } from '@/api/client'
import * as api from '@/api/statistiques'
import HistogrammeMensuel from '@/components/statistiques/HistogrammeMensuel.vue'
import { heures } from '@/domaine/format'
import {
	CHOIX_PERIODES,
	aujourdhui,
	bornesPeriode,
	libellePeriode,
	type ChoixPeriode,
} from '@/domaine/periode'
import {
	COULEURS_GRAPHIQUE,
	COULEURS_TYPES,
	libelleType,
	statut as definitionStatut,
} from '@/domaine/referentiel'
import { useNotificationsStore } from '@/stores/notifications'
import { useReferentielsStore } from '@/stores/referentiels'
import type { Statistiques } from '@/types/api'

const route = useRoute()
const router = useRouter()
const referentiels = useReferentielsStore()
const notifications = useNotificationsStore()

const texteQuery = (cle: string) => {
	const valeur = route.query[cle]
	return typeof valeur === 'string' && valeur !== '' ? valeur : null
}
const DATE = /^\d{4}-\d{2}-\d{2}$/

const choixInitial = texteQuery('periode') as ChoixPeriode | null
const choix = ref<ChoixPeriode>(
	CHOIX_PERIODES.some((c) => c.code === choixInitial) ? choixInitial! : '6m',
)
const defaut = bornesPeriode('6m')
const du = ref(DATE.test(texteQuery('du') ?? '') ? texteQuery('du')! : defaut.du)
const au = ref(DATE.test(texteQuery('au') ?? '') ? texteQuery('au')! : defaut.au)
const application = ref<string | null>(texteQuery('application'))

const stats = ref<Statistiques | null>(null)
const chargement = ref(false)
const erreurPeriode = ref('')
/** Seule la réponse à la dernière demande est affichée. */
let derniereDemande = 0

/** Bornes envoyées à l'API : celles du choix, ou les dates saisies. */
const bornes = computed(() =>
	choix.value === 'perso' ? { du: du.value, au: au.value } : bornesPeriode(choix.value),
)

async function charger(): Promise<void> {
	erreurPeriode.value = ''
	if (!bornes.value.du || !bornes.value.au || bornes.value.du > bornes.value.au) {
		erreurPeriode.value = 'La date de fin doit suivre la date de début.'
		return
	}
	const demande = ++derniereDemande
	chargement.value = true
	try {
		const resultat = await api.lire({ ...bornes.value, application: application.value })
		if (demande === derniereDemande) stats.value = resultat
	} catch (erreur) {
		if (demande === derniereDemande) notifications.erreur(messageErreur(erreur))
	} finally {
		if (demande === derniereDemande) chargement.value = false
	}
}

function memoriserDansUrl(): void {
	const query: Record<string, string> = {}
	if (choix.value !== '6m') query.periode = choix.value
	if (choix.value === 'perso') Object.assign(query, { du: du.value, au: au.value })
	if (application.value) query.application = application.value
	void router.replace({ query })
}

onMounted(() => {
	referentiels.charger().catch((e) => notifications.erreur(messageErreur(e)))
	void charger()
})

watch([choix, du, au, application], () => {
	memoriserDansUrl()
	void charger()
})

/** En passant en « Personnalisée », on part de la période affichée. */
watch(choix, (nouveau, ancien) => {
	if (nouveau === 'perso' && ancien !== 'perso') {
		const precedentes = bornesPeriode(ancien)
		du.value = precedentes.du
		au.value = precedentes.au
	}
})

const sousTitre = computed(() =>
	stats.value ? libellePeriode(stats.value.periode.du, stats.value.periode.au) : '',
)

/** Largeur d'une barre de répartition : part des tickets ouverts. */
function part(total: number): string {
	const ouverts = stats.value?.ouverts.total ?? 0
	return ouverts ? `${Math.round((total / ouverts) * 100)}%` : '0%'
}

function pluriel(nombre: number, singulier: string, plurielTexte: string): string {
	return `${nombre} ${nombre > 1 ? plurielTexte : singulier}`
}
</script>

<template>
	<div>
		<header class="entete-page">
			<div>
				<h1>Statistiques</h1>
				<p class="sous-titre">{{ sousTitre }}</p>
			</div>
			<div class="actions" role="group" aria-label="Période et application">
				<label class="visuellement-cache" for="s-periode">Période</label>
				<select id="s-periode" v-model="choix" class="champ menu">
					<option v-for="c in CHOIX_PERIODES" :key="c.code" :value="c.code">
						{{ c.libelle }}
					</option>
				</select>
				<template v-if="choix === 'perso'">
					<label class="visuellement-cache" for="s-du">Du</label>
					<input
						id="s-du"
						v-model.lazy="du"
						type="date"
						class="champ menu"
						:max="aujourdhui()"
						:aria-invalid="!!erreurPeriode"
						aria-describedby="s-erreur"
					/>
					<span aria-hidden="true">→</span>
					<label class="visuellement-cache" for="s-au">Au</label>
					<input
						id="s-au"
						v-model.lazy="au"
						type="date"
						class="champ menu"
						:aria-invalid="!!erreurPeriode"
						aria-describedby="s-erreur"
					/>
				</template>
				<label class="visuellement-cache" for="s-application">Application</label>
				<select id="s-application" v-model="application" class="champ menu">
					<option :value="null">Application : toutes</option>
					<option v-for="a in referentiels.applications" :key="a.code" :value="a.code">
						{{ a.nom }}
					</option>
				</select>
			</div>
		</header>
		<p v-if="erreurPeriode" id="s-erreur" class="erreur-champ" role="alert">
			{{ erreurPeriode }}
		</p>

		<div v-if="stats" class="tableau-de-bord" :aria-busy="chargement">
			<section class="tuiles" aria-label="Indicateurs">
				<div class="panneau tuile">
					<h2>Tickets ouverts</h2>
					<p class="valeur">{{ stats.ouverts.total }}</p>
					<p class="detail">dont {{ stats.ouverts.a_trier }} à trier</p>
				</div>
				<div class="panneau tuile">
					<h2>Terminés ce mois-ci</h2>
					<p class="valeur">{{ stats.termines_ce_mois.total }}</p>
					<p class="detail">
						{{ stats.termines_ce_mois.mois_precedent }} le mois dernier
					</p>
				</div>
				<div class="panneau tuile">
					<h2>Délai moyen de traitement</h2>
					<p class="valeur">
						{{
							stats.delai_moyen_jours === null
								? '—'
								: `${stats.delai_moyen_jours.toLocaleString('fr-FR')} j`
						}}
					</p>
					<p class="detail">de la demande à « Fait »</p>
				</div>
				<div class="panneau tuile">
					<h2>Temps estimé restant</h2>
					<p class="valeur">{{ heures(stats.temps_restant.heures, '0 h') }}</p>
					<p class="detail">
						sur les tickets ouverts<template v-if="stats.temps_restant.non_estimes">
							·
							{{
								pluriel(
									stats.temps_restant.non_estimes,
									'non estimé',
									'non estimés',
								)
							}}</template
						>
					</p>
				</div>
			</section>

			<div class="graphiques">
				<section class="panneau carte-graphique" aria-labelledby="titre-histogramme">
					<div class="entete-carte">
						<h2 id="titre-histogramme">Tickets créés et terminés par mois</h2>
						<ul class="legende" aria-hidden="true">
							<li>
								<span
									class="puce"
									:style="{ background: COULEURS_GRAPHIQUE.crees }"
								></span>
								Créés
							</li>
							<li>
								<span
									class="puce"
									:style="{ background: COULEURS_GRAPHIQUE.termines }"
								></span>
								Terminés
							</li>
						</ul>
					</div>
					<HistogrammeMensuel :mois="stats.par_mois" />
				</section>

				<section class="panneau repartition" aria-labelledby="titre-repartition">
					<h2 id="titre-repartition">Répartition des tickets ouverts</h2>
					<h3>Par application</h3>
					<ul>
						<li v-for="a in stats.repartition.par_application" :key="a.code">
							<span class="ligne"
								><span>{{ a.nom }}</span
								><strong>{{ a.total }}</strong></span
							>
							<span class="jauge" aria-hidden="true"
								><span
									:style="{ width: part(a.total), background: 'var(--primaire)' }"
								></span
							></span>
						</li>
					</ul>
					<h3>Par type</h3>
					<ul>
						<li v-for="t in stats.repartition.par_type" :key="t.type">
							<span class="ligne"
								><span>{{ libelleType(t.type, true) }}</span
								><strong>{{ t.total }}</strong></span
							>
							<span class="jauge" aria-hidden="true"
								><span
									:style="{
										width: part(t.total),
										background: COULEURS_TYPES[t.type],
									}"
								></span
							></span>
						</li>
					</ul>
				</section>
			</div>

			<section class="panneau anciens" aria-labelledby="titre-anciens">
				<h2 id="titre-anciens">Tickets ouverts les plus anciens</h2>
				<table v-if="stats.plus_anciens.length">
					<thead>
						<tr>
							<th scope="col">ID</th>
							<th scope="col">Titre</th>
							<th scope="col">Statut</th>
							<th scope="col" class="nombre">Ouvert depuis</th>
						</tr>
					</thead>
					<tbody>
						<tr v-for="t in stats.plus_anciens" :key="t.reference">
							<td class="reference">{{ t.reference }}</td>
							<td>
								<RouterLink
									:to="{ name: 'ticket', params: { reference: t.reference } }"
									>{{ t.titre }}</RouterLink
								>
							</td>
							<td>{{ definitionStatut(t.statut).libelle }}</td>
							<td class="nombre">{{ t.age_jours }} j</td>
						</tr>
					</tbody>
				</table>
				<p v-else class="vide">Aucun ticket ouvert.</p>
			</section>
		</div>
		<p v-else-if="chargement" class="vide">Chargement des statistiques…</p>
	</div>
</template>

<style scoped>
.menu {
	width: auto;
	font-weight: 500;
}
.tableau-de-bord {
	display: flex;
	flex-direction: column;
	gap: 20px;
}
.tableau-de-bord[aria-busy='true'] {
	opacity: 0.6;
}
.tuiles {
	display: grid;
	grid-template-columns: repeat(4, minmax(0, 1fr));
	gap: 16px;
}
.tuile {
	padding: 20px;
}
.tuile h2 {
	color: var(--texte-2);
	font-size: 13px;
	font-weight: 500;
}
.valeur {
	margin: 6px 0 4px;
	font-size: 30px;
	font-weight: 700;
	line-height: 1.2;
}
.detail {
	margin: 0;
	color: var(--texte-3);
	font-size: 12px;
}
.graphiques {
	display: grid;
	grid-template-columns: minmax(0, 2fr) minmax(280px, 1fr);
	gap: 16px;
}
.carte-graphique,
.repartition,
.anciens {
	padding: 22px;
}
h2 {
	font-size: 15px;
	font-weight: 600;
}
.entete-carte {
	display: flex;
	align-items: center;
	justify-content: space-between;
	margin-bottom: 16px;
}
.legende {
	display: flex;
	gap: 16px;
	margin: 0;
	padding: 0;
	color: var(--texte-2);
	font-size: 12px;
	list-style: none;
}
.legende li {
	display: flex;
	align-items: center;
	gap: 6px;
}
.puce {
	width: 10px;
	height: 10px;
	border-radius: 2px;
}
.repartition h3 {
	margin: 16px 0 8px;
	color: var(--texte-2);
	font-size: 12px;
	font-weight: 600;
	text-transform: uppercase;
	letter-spacing: 0.03em;
}
.repartition ul {
	display: flex;
	flex-direction: column;
	gap: 12px;
	margin: 0;
	padding: 0;
	list-style: none;
}
.ligne {
	display: flex;
	justify-content: space-between;
	margin-bottom: 6px;
}
.jauge {
	display: block;
	height: 6px;
	border-radius: 999px;
	background: #f3f4f6;
}
.jauge > span {
	display: block;
	height: 100%;
	border-radius: 999px;
}
.anciens table {
	width: 100%;
	margin-top: 12px;
	border-collapse: collapse;
}
.anciens th,
.anciens td {
	padding: 10px;
	border-bottom: 1px solid #f0f1f3;
	text-align: left;
}
.anciens th {
	color: var(--texte-2);
	font-weight: 500;
}
.anciens td a {
	color: var(--texte);
	text-decoration: none;
}
.anciens td a:hover {
	text-decoration: underline;
}
.nombre {
	text-align: right !important;
	font-weight: 600;
}
.vide {
	color: var(--texte-3);
}
@media (width < 1100px) {
	.tuiles {
		grid-template-columns: repeat(2, minmax(0, 1fr));
	}
	.graphiques {
		grid-template-columns: minmax(0, 1fr);
	}
}
</style>
