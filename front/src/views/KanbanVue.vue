<script setup lang="ts">
// Kanban (§ 12.1) : une colonne par statut, glisser-déposer entre et dans les colonnes.
import { onMounted, ref, watch } from 'vue'
import draggable from 'vuedraggable'
import { messageErreur } from '@/api/client'
import ChampRecherche from '@/components/communs/ChampRecherche.vue'
import PastilleStatut from '@/components/communs/PastilleStatut.vue'
import CarteTicket from '@/components/tickets/CarteTicket.vue'
import FenetreRefus from '@/components/tickets/FenetreRefus.vue'
import FormulaireTicket from '@/components/tickets/FormulaireTicket.vue'
import { heures } from '@/domaine/format'
import { PRIORITES, STATUTS, TYPES } from '@/domaine/referentiel'
import { JOURS_FERMES, useKanbanStore } from '@/stores/kanban'
import { useNotificationsStore } from '@/stores/notifications'
import { useReferentielsStore } from '@/stores/referentiels'
import { useSessionStore } from '@/stores/session'
import type { StatutTicket, Ticket } from '@/types/api'

const kanban = useKanbanStore()
const referentiels = useReferentielsStore()
const session = useSessionStore()
const notifications = useNotificationsStore()

const creation = ref(false)
/** Dépôt dans « Refusé » en attente du commentaire public. */
const refusEnAttente = ref<{ ticket: Ticket; index: number } | null>(null)

async function charger(): Promise<void> {
	try {
		await kanban.charger()
	} catch (erreur) {
		notifications.erreur(messageErreur(erreur))
	}
}

onMounted(async () => {
	referentiels.charger().catch((e) => notifications.erreur(messageErreur(e)))
	await charger()
})

watch(
	() => ({ ...kanban.filtres }),
	() => charger(),
)

interface EvenementChangement {
	added?: { element: Ticket; newIndex: number }
	moved?: { element: Ticket; newIndex: number }
}

async function surChangement(statut: StatutTicket, evenement: EvenementChangement): Promise<void> {
	const depot = evenement.added ?? evenement.moved
	if (!depot) return // « removed » : traité par la colonne d'arrivée

	if (statut === 'refuse' && depot.element.statut !== 'refuse') {
		refusEnAttente.value = { ticket: depot.element, index: depot.newIndex }
		return
	}
	await deplacer(depot.element, statut, depot.newIndex)
}

async function deplacer(
	ticket: Ticket,
	statut: StatutTicket,
	index: number,
	commentaire?: string,
): Promise<void> {
	try {
		await kanban.deplacer(ticket, statut, index, commentaire)
	} catch (erreur) {
		notifications.erreur(`Déplacement annulé : ${messageErreur(erreur)}`)
	}
}

async function confirmerRefus(commentaire: string): Promise<void> {
	const attente = refusEnAttente.value
	refusEnAttente.value = null
	if (attente) await deplacer(attente.ticket, 'refuse', attente.index, commentaire)
}

function annulerRefus(): void {
	refusEnAttente.value = null
	kanban.annuler()
}

async function ticketCree(ticket: Ticket): Promise<void> {
	creation.value = false
	notifications.succes(`Ticket ${ticket.reference} créé.`)
	await charger()
}

function choisirApplication(code: string | null): void {
	kanban.filtres.application = code
}
</script>

<template>
	<div>
		<header class="entete-page">
			<div>
				<h1>Kanban</h1>
				<p class="sous-titre">
					{{ kanban.nombreTickets }} tickets ·
					{{ heures(kanban.heuresRestantes, '0 h') }} estimées restantes
				</p>
			</div>
			<div class="actions">
				<ChampRecherche v-model="kanban.filtres.q" placeholder="Rechercher un ticket" />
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
			<button
				type="button"
				class="pilule"
				:aria-pressed="kanban.filtres.application === null"
				@click="choisirApplication(null)"
			>
				Toutes
			</button>
			<button
				v-for="a in referentiels.applications"
				:key="a.code"
				type="button"
				class="pilule"
				:aria-pressed="kanban.filtres.application === a.code"
				@click="choisirApplication(a.code)"
			>
				{{ a.nom }}
			</button>
			<span class="separateur" aria-hidden="true"></span>
			<label class="visuellement-cache" for="k-type">Type</label>
			<select id="k-type" v-model="kanban.filtres.type" class="champ menu">
				<option :value="null">Type : tous</option>
				<option v-for="t in TYPES" :key="t.code" :value="t.code">{{ t.libelle }}</option>
			</select>
			<label class="visuellement-cache" for="k-assigne">Assigné</label>
			<select id="k-assigne" v-model="kanban.filtres.assigne" class="champ menu">
				<option :value="null">Assigné : tous</option>
				<option value="aucun">Non assigné</option>
				<option v-for="m in referentiels.membres" :key="m.id" :value="m.id">
					{{ m.nom }}
				</option>
			</select>
			<label class="visuellement-cache" for="k-priorite">Priorité</label>
			<select id="k-priorite" v-model="kanban.filtres.priorite" class="champ menu">
				<option :value="null">Priorité : toutes</option>
				<option v-for="p in PRIORITES" :key="p.code" :value="p.code">
					{{ p.libelle }}
				</option>
			</select>
		</div>

		<div class="tableau" :aria-busy="kanban.chargement">
			<section
				v-for="s in STATUTS"
				:key="s.code"
				class="colonne"
				:aria-labelledby="`col-${s.code}`"
			>
				<h2 :id="`col-${s.code}`" class="entete-colonne">
					<PastilleStatut :statut="s.code" sans-libelle />
					<span>{{ s.libelle }}</span>
					<span class="compteur">{{ kanban.totaux[s.code] }}</span>
				</h2>

				<draggable
					:list="kanban.colonnes[s.code]"
					item-key="reference"
					group="tickets"
					class="cartes"
					tag="ul"
					:disabled="!session.peutModifier"
					:animation="150"
					ghost-class="fantome"
					@start="kanban.memoriser()"
					@change="surChangement(s.code, $event)"
				>
					<template #item="{ element }">
						<li><CarteTicket :ticket="element" /></li>
					</template>
				</draggable>

				<button
					v-if="s.code === 'fait' || s.code === 'refuse'"
					type="button"
					class="voir-tout"
					@click="kanban.basculerVoirTout(s.code)"
				>
					{{
						kanban.voirTout[s.code]
							? `Seulement les ${JOURS_FERMES} derniers jours`
							: 'Voir tout'
					}}
				</button>
			</section>
		</div>

		<FormulaireTicket
			v-if="creation"
			:application-par-defaut="kanban.filtres.application"
			@enregistre="ticketCree"
			@fermer="creation = false"
		/>
		<FenetreRefus
			v-if="refusEnAttente"
			:reference="refusEnAttente.ticket.reference"
			@confirmer="confirmerRefus"
			@annuler="annulerRefus"
		/>
	</div>
</template>

<style scoped>
.menu {
	width: auto;
	font-weight: 500;
}
.separateur {
	width: 1px;
	height: 28px;
	margin: 0 6px;
	background: var(--bordure);
}
.tableau {
	display: flex;
	align-items: flex-start;
	gap: 16px;
	overflow-x: auto;
	padding-bottom: 12px;
}
.colonne {
	display: flex;
	flex-direction: column;
	width: 270px;
	flex-shrink: 0;
	padding: 12px;
	border-radius: var(--rayon-panneau);
	background: var(--colonne);
}
.entete-colonne {
	display: flex;
	align-items: center;
	gap: 8px;
	padding: 2px 4px 12px;
	font-size: 15px;
	font-weight: 600;
}
.compteur {
	padding: 0 8px;
	border-radius: 999px;
	background: var(--surface);
	color: var(--texte-2);
	font-size: 12px;
	font-weight: 500;
}
.cartes {
	display: flex;
	flex-direction: column;
	gap: 10px;
	min-height: 60px;
	margin: 0;
	padding: 0;
	list-style: none;
}
.fantome {
	opacity: 0.4;
}
.voir-tout {
	min-height: 40px;
	margin-top: 8px;
	border: none;
	background: transparent;
	color: var(--primaire-fonce);
	font: inherit;
	font-weight: 500;
	cursor: pointer;
}
.voir-tout:hover {
	text-decoration: underline;
}
</style>
