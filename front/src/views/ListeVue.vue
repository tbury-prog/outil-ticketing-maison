<script setup lang="ts">
// Liste (§ 12.2) : filtrable, triable, paginée, groupable. Les filtres, le tri et
// les colonnes sont conservés dans l'URL et dans le localStorage.
import { computed, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { messageErreur } from '@/api/client'
import * as api from '@/api/tickets'
import BadgeType from '@/components/communs/BadgeType.vue'
import ChampRecherche from '@/components/communs/ChampRecherche.vue'
import PastilleStatut from '@/components/communs/PastilleStatut.vue'
import FormulaireTicket from '@/components/tickets/FormulaireTicket.vue'
import {
	COLONNES,
	type CleColonne,
	colonnesExport,
	type EtatListe,
	type Regroupement,
	depuisQuery,
	enregistrerPreferences,
	lirePreferences,
	parametresApi,
	versQuery,
} from '@/composables/etatListe'
import { enregistrerFichier } from '@/domaine/fichier'
import { date, heures, nomCourt } from '@/domaine/format'
import { STATUTS, libellePriorite, statut as definitionStatut } from '@/domaine/referentiel'
import { useNotificationsStore } from '@/stores/notifications'
import { useReferentielsStore } from '@/stores/referentiels'
import { useSessionStore } from '@/stores/session'
import type { MetaPagination, StatutTicket, Ticket } from '@/types/api'

const PAR_PAGE = 50

const route = useRoute()
const router = useRouter()
const referentiels = useReferentielsStore()
const session = useSessionStore()
const notifications = useNotificationsStore()

// L'URL l'emporte sur les préférences enregistrées.
const etat = ref<EtatListe>(depuisQuery(route.query, lirePreferences()))
const tickets = ref<Ticket[]>([])
const meta = ref<MetaPagination>({ page: 1, per_page: PAR_PAGE, total: 0, estimation_heures: 0 })
const chargement = ref(false)
const creation = ref(false)
const exportEnCours = ref(false)

const visible = (cle: CleColonne) => !etat.value.masquees.includes(cle)
const nombrePages = computed(() => Math.max(1, Math.ceil(meta.value.total / meta.value.per_page)))
const nombreColonnes = computed(() => 2 + COLONNES.filter((c) => visible(c.cle)).length)

/** Valeur du menu Statut : « ouverts », « tous » ou un statut. */
const choixStatut = computed({
	get: () => (Array.isArray(etat.value.statut) ? etat.value.statut.join(',') : etat.value.statut),
	set: (valeur: string) => {
		etat.value.statut =
			valeur === 'ouverts' || valeur === 'tous'
				? valeur
				: (valeur.split(',') as StatutTicket[])
	},
})

async function charger(): Promise<void> {
	chargement.value = true
	try {
		const page = await api.lister(parametresApi(etat.value, PAR_PAGE))
		tickets.value = page.data
		meta.value = page.meta
	} catch (erreur) {
		notifications.erreur(messageErreur(erreur))
	} finally {
		chargement.value = false
	}
}

onMounted(() => {
	referentiels.charger().catch((e) => notifications.erreur(messageErreur(e)))
	void router.replace({ query: versQuery(etat.value) })
	void charger()
})

// Tout changement de filtre revient à la page 1.
watch(
	() => [
		etat.value.q,
		etat.value.application,
		etat.value.statut,
		etat.value.type,
		etat.value.grouper,
	],
	() => (etat.value.page = 1),
	{ deep: true },
)

watch(
	etat,
	(nouvel) => {
		enregistrerPreferences(nouvel)
		void router.replace({ query: versQuery(nouvel) })
		void charger()
	},
	{ deep: true },
)

/** Export Excel (§ 11) : filtres, tri et colonnes affichés. */
async function exporter(): Promise<void> {
	exportEnCours.value = true
	try {
		const { fichier, nom } = await api.exporter(
			parametresApi(etat.value, PAR_PAGE),
			colonnesExport(etat.value),
		)
		enregistrerFichier(fichier, nom)
	} catch (erreur) {
		notifications.erreur(`Export impossible : ${messageErreur(erreur)}`)
	} finally {
		exportEnCours.value = false
	}
}

/** Clic sur un en-tête : tri croissant, puis décroissant. */
function trier(champ: string): void {
	etat.value.sort = etat.value.sort === champ ? `-${champ}` : champ
}

function sensTri(champ: string): 'ascending' | 'descending' | 'none' {
	if (etat.value.sort === champ) return 'ascending'
	if (etat.value.sort === `-${champ}`) return 'descending'
	return 'none'
}

function basculerColonne(cle: CleColonne): void {
	const masquees = etat.value.masquees
	etat.value.masquees = masquees.includes(cle)
		? masquees.filter((c) => c !== cle)
		: [...masquees, cle]
}

function categorieAffichee(ticket: Ticket): string {
	return ticket.categorie ? (ticket.categorie.parent?.nom ?? ticket.categorie.nom) : '—'
}

function libelleGroupe(ticket: Ticket, regroupement: Regroupement): string {
	switch (regroupement) {
		case 'categorie':
			return ticket.categorie ? categorieAffichee(ticket) : 'Sans catégorie'
		case 'application':
			return ticket.application.nom
		case 'statut':
			return definitionStatut(ticket.statut).libelle
		case 'assigne':
			return ticket.assigne?.nom ?? 'Non assigné'
		default:
			return ''
	}
}

/** Lignes du tableau, avec une ligne d'en-tête à chaque changement de groupe. */
const lignes = computed(() => {
	const resultat: ({ groupe: string } | { ticket: Ticket })[] = []
	let groupeCourant: string | null = null
	for (const ticket of tickets.value) {
		if (etat.value.grouper !== 'aucun') {
			const groupe = libelleGroupe(ticket, etat.value.grouper)
			if (groupe !== groupeCourant) {
				resultat.push({ groupe })
				groupeCourant = groupe
			}
		}
		resultat.push({ ticket })
	}
	return resultat
})

const EN_TETES: {
	cle: CleColonne | 'reference' | 'titre'
	libelle: string
	tri: string
	droite?: boolean
}[] = [
	{ cle: 'reference', libelle: 'ID', tri: 'reference' },
	{ cle: 'titre', libelle: 'Titre', tri: 'titre' },
	{ cle: 'application', libelle: 'Application', tri: 'application' },
	{ cle: 'categorie', libelle: 'Catégorie', tri: 'categorie' },
	{ cle: 'type', libelle: 'Type', tri: 'type' },
	{ cle: 'priorite', libelle: 'Priorité', tri: 'priorite' },
	{ cle: 'estimation', libelle: 'Estim.', tri: 'estimation_heures', droite: true },
	{ cle: 'statut', libelle: 'Statut', tri: 'statut' },
	{ cle: 'assigne', libelle: 'Assigné', tri: 'assigne' },
	{ cle: 'demandeur', libelle: 'Demandeur', tri: 'demandeur' },
	{ cle: 'creation', libelle: 'Créé le', tri: 'created_at' },
]

const enTetesVisibles = computed(() =>
	EN_TETES.filter((e) => e.cle === 'reference' || e.cle === 'titre' || visible(e.cle)),
)

async function ticketCree(ticket: Ticket): Promise<void> {
	creation.value = false
	notifications.succes(`Ticket ${ticket.reference} créé.`)
	await charger()
}
</script>

<template>
	<div>
		<header class="entete-page">
			<div>
				<h1>Liste des tickets</h1>
				<p class="sous-titre">Les mêmes tickets que le Kanban, ligne par ligne</p>
			</div>
			<div class="actions">
				<details class="menu-colonnes">
					<summary class="bouton">Colonnes</summary>
					<fieldset class="panneau liste-colonnes">
						<legend class="visuellement-cache">Colonnes affichées</legend>
						<label v-for="c in COLONNES" :key="c.cle" class="choix">
							<input
								type="checkbox"
								:checked="visible(c.cle)"
								@change="basculerColonne(c.cle)"
							/>
							{{ c.libelle }}
						</label>
					</fieldset>
				</details>
				<button
					type="button"
					class="bouton bouton-succes"
					:disabled="exportEnCours"
					:aria-busy="exportEnCours"
					@click="exporter"
				>
					<svg
						aria-hidden="true"
						width="16"
						height="16"
						viewBox="0 0 24 24"
						fill="none"
						stroke="currentColor"
						stroke-width="2"
						stroke-linecap="round"
						stroke-linejoin="round"
					>
						<path d="M12 3v12m0 0-4-4m4 4 4-4M5 21h14" />
					</svg>
					{{ exportEnCours ? 'Export en cours…' : 'Exporter Excel' }}
				</button>
				<button
					v-if="session.peutModifier"
					type="button"
					class="bouton bouton-primaire"
					@click="creation = true"
				>
					+ Nouveau ticket
				</button>
			</div>
		</header>

		<div class="barre-filtres" role="group" aria-label="Filtres">
			<ChampRecherche v-model="etat.q" />
			<label class="visuellement-cache" for="l-application">Application</label>
			<select id="l-application" v-model="etat.application" class="champ menu">
				<option :value="null">Application : toutes</option>
				<option v-for="a in referentiels.applications" :key="a.code" :value="a.code">
					{{ a.nom }}
				</option>
			</select>
			<label class="visuellement-cache" for="l-statut">Statut</label>
			<select id="l-statut" v-model="choixStatut" class="champ menu">
				<option value="ouverts">Statut : ouverts</option>
				<option value="tous">Statut : tous</option>
				<option v-for="s in STATUTS" :key="s.code" :value="s.code">{{ s.libelle }}</option>
			</select>
			<label class="visuellement-cache" for="l-type">Type</label>
			<select id="l-type" v-model="etat.type" class="champ menu">
				<option :value="null">Type : tous</option>
				<option v-for="t in referentiels.types" :key="t.code" :value="t.code">
					{{ t.libelle }}
				</option>
			</select>
			<label class="visuellement-cache" for="l-grouper">Grouper par</label>
			<select id="l-grouper" v-model="etat.grouper" class="champ menu">
				<option value="aucun">Grouper par : aucun</option>
				<option value="categorie">Grouper par : catégorie</option>
				<option value="application">Grouper par : application</option>
				<option value="statut">Grouper par : statut</option>
				<option value="assigne">Grouper par : assigné</option>
			</select>
		</div>

		<div class="panneau defilement">
			<table :aria-busy="chargement">
				<caption class="visuellement-cache">
					Tickets
				</caption>
				<thead>
					<tr>
						<th
							v-for="e in enTetesVisibles"
							:key="e.cle"
							scope="col"
							:aria-sort="sensTri(e.tri)"
							:class="{ droite: e.droite }"
						>
							<button type="button" class="tri" @click="trier(e.tri)">
								{{ e.libelle }}
								<span aria-hidden="true">{{
									sensTri(e.tri) === 'ascending'
										? '▲'
										: sensTri(e.tri) === 'descending'
											? '▼'
											: ''
								}}</span>
							</button>
						</th>
					</tr>
				</thead>
				<tbody>
					<template
						v-for="(ligne, i) in lignes"
						:key="'ticket' in ligne ? ligne.ticket.reference : `g-${i}`"
					>
						<tr v-if="'groupe' in ligne" class="groupe">
							<th :colspan="nombreColonnes" scope="rowgroup">{{ ligne.groupe }}</th>
						</tr>
						<tr v-else>
							<td class="reference">{{ ligne.ticket.reference }}</td>
							<td class="titre">
								<RouterLink
									:to="{
										name: 'ticket',
										params: { reference: ligne.ticket.reference },
									}"
								>
									{{ ligne.ticket.titre }}
								</RouterLink>
							</td>
							<td v-if="visible('application')">
								{{ ligne.ticket.application.nom }}
							</td>
							<td v-if="visible('categorie')" class="secondaire">
								{{ categorieAffichee(ligne.ticket) }}
							</td>
							<td v-if="visible('type')"><BadgeType :type="ligne.ticket.type" /></td>
							<td v-if="visible('priorite')">
								{{ libellePriorite(ligne.ticket.priorite) }}
							</td>
							<td v-if="visible('estimation')" class="droite">
								{{ heures(ligne.ticket.estimation_heures, '—') }}
							</td>
							<td v-if="visible('statut')">
								<PastilleStatut :statut="ligne.ticket.statut" />
							</td>
							<td v-if="visible('assigne')">
								{{
									ligne.ticket.assigne ? nomCourt(ligne.ticket.assigne.nom) : '—'
								}}
							</td>
							<td v-if="visible('demandeur')" class="secondaire">
								{{ nomCourt(ligne.ticket.demandeur.nom) }}
							</td>
							<td v-if="visible('creation')" class="secondaire">
								{{ date(ligne.ticket.created_at) }}
							</td>
						</tr>
					</template>
					<tr v-if="!chargement && tickets.length === 0">
						<td :colspan="nombreColonnes" class="vide">
							Aucun ticket ne correspond à ces filtres.
						</td>
					</tr>
				</tbody>
			</table>
		</div>

		<footer class="pied">
			<span
				>{{ meta.total }} tickets affichés ·
				{{ heures(meta.estimation_heures, '0 h') }} estimées</span
			>
			<nav v-if="nombrePages > 1" class="pagination" aria-label="Pagination">
				<button
					type="button"
					class="bouton"
					:disabled="etat.page <= 1"
					@click="etat.page--"
				>
					Précédent
				</button>
				<span>Page {{ etat.page }} sur {{ nombrePages }}</span>
				<button
					type="button"
					class="bouton"
					:disabled="etat.page >= nombrePages"
					@click="etat.page++"
				>
					Suivant
				</button>
			</nav>
			<span>L'export reprend exactement les colonnes et les filtres affichés</span>
		</footer>

		<FormulaireTicket
			v-if="creation"
			:application-par-defaut="etat.application"
			@enregistre="ticketCree"
			@fermer="creation = false"
		/>
	</div>
</template>

<style scoped>
.menu {
	width: auto;
	font-weight: 500;
}
.menu-colonnes {
	position: relative;
}
.menu-colonnes summary {
	list-style: none;
}
.menu-colonnes summary::-webkit-details-marker {
	display: none;
}
.liste-colonnes {
	position: absolute;
	right: 0;
	z-index: 10;
	display: flex;
	flex-direction: column;
	min-width: 200px;
	margin: 6px 0 0;
	padding: 8px 12px;
}
.choix {
	display: flex;
	align-items: center;
	gap: 8px;
	min-height: 36px;
}
/* Les tableaux défilent horizontalement sur petit écran (§ 12.0). */
.defilement {
	overflow-x: auto;
}
table {
	width: 100%;
	border-collapse: collapse;
}
th,
td {
	padding: 14px;
	border-bottom: 1px solid var(--bordure);
	text-align: left;
	vertical-align: middle;
}
thead th {
	padding: 0 6px;
	white-space: nowrap;
}
.tri {
	min-height: 44px;
	padding: 0 8px;
	border: none;
	background: none;
	color: var(--texte);
	font: inherit;
	font-weight: 600;
	cursor: pointer;
}
.droite,
.droite .tri {
	text-align: right;
}
.titre {
	min-width: 180px;
	max-width: 260px;
}
.titre a {
	color: var(--texte);
	text-decoration: none;
}
.titre a:hover {
	color: var(--primaire);
	text-decoration: underline;
}
.secondaire {
	color: var(--texte-2);
}
.groupe th {
	padding: 10px 14px;
	background: #f9fafb;
	color: var(--texte-2);
	font-size: 13px;
	font-weight: 600;
}
.vide {
	padding: 32px;
	color: var(--texte-2);
	text-align: center;
}
tbody tr:last-child td {
	border-bottom: none;
}
.pied {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	justify-content: space-between;
	gap: 12px;
	margin-top: 16px;
	color: var(--texte-2);
}
.pagination {
	display: flex;
	align-items: center;
	gap: 12px;
}
</style>
