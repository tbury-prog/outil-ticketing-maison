<script setup lang="ts">
// Détail d'un ticket (§ 12.3) : description, commentaires, historique, et panneau
// de droite modifiable. Le lecteur voit tout en lecture seule.
import { computed, nextTick, ref, watch } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { messageErreur } from '@/api/client'
import * as api from '@/api/tickets'
import type { DonneesTicket } from '@/api/tickets'
import AvatarInitiales from '@/components/communs/AvatarInitiales.vue'
import BadgeType from '@/components/communs/BadgeType.vue'
import FenetreRefus from '@/components/tickets/FenetreRefus.vue'
import FormulaireTicket from '@/components/tickets/FormulaireTicket.vue'
import {
	date,
	dateHeureCommentaire,
	dateHeureCourte,
	heures,
	initiales,
	nomCourt,
} from '@/domaine/format'
import { phraseHistorique } from '@/domaine/historique'
import {
	PRIORITES,
	STATUTS,
	actionPrincipale,
	libellePriorite,
	statut as definitionStatut,
} from '@/domaine/referentiel'
import { useNotificationsStore } from '@/stores/notifications'
import { useReferentielsStore } from '@/stores/referentiels'
import { useSessionStore } from '@/stores/session'
import type {
	Categorie,
	Commentaire,
	LigneHistorique,
	StatutTicket,
	Ticket,
	Visibilite,
} from '@/types/api'

const props = defineProps<{ reference: string }>()

const router = useRouter()
const session = useSessionStore()
const referentiels = useReferentielsStore()
const notifications = useNotificationsStore()

const ticket = ref<Ticket | null>(null)
const commentaires = ref<Commentaire[]>([])
const historique = ref<LigneHistorique[]>([])
const categories = ref<Categorie[]>([])
const introuvable = ref(false)
const edition = ref(false)
const refusDemande = ref(false)
const titreEnEdition = ref(false)
const titreSaisi = ref('')
const champTitre = ref<HTMLInputElement | null>(null)
const nouveauCommentaire = ref('')
const visibiliteCommentaire = ref<Visibilite>('interne')
const envoiCommentaire = ref(false)
const estimationSaisie = ref('')

/** « Entreprises › Fiche entreprise », ou « — ». */
const cheminCategorie = computed(() => {
	const categorie = ticket.value?.categorie
	if (!categorie) return '—'
	return categorie.parent ? `${categorie.parent.nom} › ${categorie.nom}` : categorie.nom
})

/** Fil d'Ariane : on revient à la vue d'où l'on vient (Kanban par défaut). */
const depuisListe =
	(window.history.state?.back as string | undefined)?.startsWith('/liste') ?? false
const retour = depuisListe ? (window.history.state.back as string) : '/kanban'

const action = computed(() => (ticket.value ? actionPrincipale(ticket.value.statut) : null))

/** Couleurs foncées pour garder un contraste ≥ 4,5:1 avec du texte blanc. */
const COULEURS_BOUTON: Record<StatutTicket, string> = {
	a_trier: '#4B5563',
	a_faire: '#2563EB',
	en_cours: '#B45309',
	en_test: '#7C3AED',
	fait: '#047857',
	refuse: '#B91C1C',
}

async function charger(): Promise<void> {
	try {
		const [t, c, h] = await Promise.all([
			api.lire(props.reference),
			api.commentaires(props.reference),
			api.historique(props.reference),
		])
		ticket.value = t
		commentaires.value = c
		historique.value = h
		estimationSaisie.value = t.estimation_heures?.toString().replace('.', ',') ?? ''
		introuvable.value = false
		categories.value = await referentiels.categories(t.application.code)
	} catch (erreur) {
		if ((erreur as { response?: { status?: number } }).response?.status === 404)
			introuvable.value = true
		else notifications.erreur(messageErreur(erreur))
	}
}

watch(() => props.reference, charger, { immediate: true })
referentiels.charger().catch((e) => notifications.erreur(messageErreur(e)))

/** Enregistre un ou plusieurs champs, puis recharge le ticket et son historique. */
async function enregistrer(donnees: DonneesTicket, message?: string): Promise<boolean> {
	if (!ticket.value) return false
	try {
		await api.modifier(ticket.value.reference, donnees)
		if (message) notifications.succes(message)
		await charger()
		return true
	} catch (erreur) {
		notifications.erreur(messageErreur(erreur))
		await charger()
		return false
	}
}

function changerStatut(nouveau: StatutTicket): void {
	if (!ticket.value || nouveau === ticket.value.statut) return
	if (nouveau === 'refuse') {
		refusDemande.value = true
		return
	}
	void enregistrer({ statut: nouveau }, `Statut : ${definitionStatut(nouveau).libelle}.`)
}

async function confirmerRefus(commentaire: string): Promise<void> {
	refusDemande.value = false
	await enregistrer({ statut: 'refuse', commentaire_refus: commentaire }, 'Ticket refusé.')
}

function surChoixStatut(evenement: Event): void {
	const select = evenement.target as HTMLSelectElement
	const nouveau = select.value as StatutTicket
	// La liste revient sur le statut actuel tant que le changement n'est pas confirmé.
	select.value = ticket.value?.statut ?? nouveau
	changerStatut(nouveau)
}

async function commencerEditionTitre(): Promise<void> {
	if (!session.peutModifier || !ticket.value) return
	titreSaisi.value = ticket.value.titre
	titreEnEdition.value = true
	await nextTick()
	champTitre.value?.focus()
}

async function validerTitre(): Promise<void> {
	if (!titreEnEdition.value) return
	titreEnEdition.value = false
	const titre = titreSaisi.value.trim()
	if (ticket.value && titre && titre !== ticket.value.titre) await enregistrer({ titre })
}

async function validerEstimation(): Promise<void> {
	if (!ticket.value) return
	const brut = estimationSaisie.value.trim().replace(',', '.')
	const valeur = brut === '' ? null : Number(brut)
	if (valeur === ticket.value.estimation_heures) return
	await enregistrer({ estimation_heures: valeur })
}

async function changerApplication(code: string): Promise<void> {
	// La catégorie appartient à l'ancienne application : elle est retirée en même temps.
	await enregistrer({ application: code, categorie_id: null })
}

async function ajouterCommentaire(): Promise<void> {
	if (!ticket.value || !nouveauCommentaire.value.trim()) return
	envoiCommentaire.value = true
	try {
		await api.commenter(
			ticket.value.reference,
			nouveauCommentaire.value.trim(),
			visibiliteCommentaire.value,
		)
		nouveauCommentaire.value = ''
		visibiliteCommentaire.value = 'interne'
		await charger()
	} catch (erreur) {
		notifications.erreur(messageErreur(erreur))
	} finally {
		envoiCommentaire.value = false
	}
}

async function supprimerCommentaire(commentaire: Commentaire): Promise<void> {
	if (
		!ticket.value ||
		!window.confirm('Supprimer ce commentaire ? La suppression sera historisée.')
	)
		return
	try {
		await api.supprimerCommentaire(ticket.value.reference, commentaire.id)
		await charger()
	} catch (erreur) {
		notifications.erreur(messageErreur(erreur))
	}
}

async function supprimerTicket(): Promise<void> {
	if (!ticket.value || !window.confirm(`Supprimer le ticket ${ticket.value.reference} ?`)) return
	try {
		await api.supprimer(ticket.value.reference)
		notifications.succes(`Ticket ${ticket.value.reference} supprimé.`)
		await router.push(retour)
	} catch (erreur) {
		notifications.erreur(messageErreur(erreur))
	}
}

async function ticketModifie(): Promise<void> {
	edition.value = false
	notifications.succes('Ticket enregistré.')
	await charger()
}

function nombre(valeur: string): number | null {
	return valeur === '' ? null : Number(valeur)
}
</script>

<template>
	<div v-if="introuvable" class="panneau message">
		<h1>Ticket introuvable</h1>
		<p>Le ticket {{ reference }} n'existe pas ou a été supprimé.</p>
		<RouterLink :to="retour">Retour</RouterLink>
	</div>

	<div v-else-if="ticket">
		<nav class="ariane" aria-label="Fil d'Ariane">
			<RouterLink :to="retour">{{ depuisListe ? 'Liste' : 'Kanban' }}</RouterLink>
			<span aria-hidden="true"> › </span>
			<span aria-current="page">{{ ticket.reference }}</span>
		</nav>

		<header class="entete-page">
			<div class="identite">
				<div class="ligne">
					<span class="reference">{{ ticket.reference }}</span>
					<BadgeType :type="ticket.type" />
				</div>
				<input
					v-if="titreEnEdition"
					ref="champTitre"
					v-model="titreSaisi"
					class="champ champ-titre"
					maxlength="200"
					aria-label="Titre du ticket"
					@keydown.enter.prevent="validerTitre"
					@keydown.esc="titreEnEdition = false"
					@blur="validerTitre"
				/>
				<h1 v-else>
					<button
						v-if="session.peutModifier"
						type="button"
						class="titre-modifiable"
						title="Modifier le titre"
						@click="commencerEditionTitre"
					>
						{{ ticket.titre }}
					</button>
					<template v-else>{{ ticket.titre }}</template>
				</h1>
			</div>
			<div v-if="session.peutModifier" class="actions">
				<button
					v-if="session.estAdmin"
					type="button"
					class="bouton bouton-danger"
					@click="supprimerTicket"
				>
					Supprimer
				</button>
				<button type="button" class="bouton" @click="edition = true">Modifier</button>
				<button
					v-if="action"
					type="button"
					class="bouton bouton-action"
					:style="{
						background: COULEURS_BOUTON[action.cible],
						borderColor: COULEURS_BOUTON[action.cible],
					}"
					@click="changerStatut(action.cible)"
				>
					{{ action.libelle }}
				</button>
			</div>
		</header>

		<div class="disposition">
			<div class="principale">
				<section class="panneau bloc" aria-labelledby="t-description">
					<h2 id="t-description">Description</h2>
					<!-- Texte simple : les retours à la ligne sont conservés par white-space (jamais de v-html). -->
					<p v-if="ticket.description" class="description">{{ ticket.description }}</p>
					<p v-else class="secondaire">Pas de description.</p>
				</section>

				<section class="panneau bloc" aria-labelledby="t-commentaires">
					<h2 id="t-commentaires">Commentaires ({{ commentaires.length }})</h2>
					<ul class="commentaires">
						<li v-for="c in commentaires" :key="c.id" class="commentaire">
							<AvatarInitiales
								:initiales="initiales(c.auteur.nom)"
								:nom="c.auteur.nom"
								:taille="32"
							/>
							<div class="corps">
								<p class="auteur">
									<strong>{{ nomCourt(c.auteur.nom) }}</strong>
									<span class="secondaire">
										· {{ dateHeureCommentaire(c.created_at) }}</span
									>
									<span v-if="c.visibilite === 'publique'" class="badge-public"
										>Public</span
									>
								</p>
								<p class="texte">{{ c.texte }}</p>
							</div>
							<button
								v-if="session.estAdmin"
								type="button"
								class="bouton bouton-icone supprimer"
								aria-label="Supprimer le commentaire"
								@click="supprimerCommentaire(c)"
							>
								<svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true">
									<path
										d="M3 4h10M6 4V2.5h4V4M4.5 4l.7 9.5h5.6l.7-9.5"
										fill="none"
										stroke="currentColor"
										stroke-width="1.4"
									/>
								</svg>
							</button>
						</li>
					</ul>

					<form
						v-if="session.peutModifier"
						class="ajout"
						@submit.prevent="ajouterCommentaire"
					>
						<label class="libelle" for="t-nouveau-commentaire"
							>Ajouter un commentaire</label
						>
						<textarea
							id="t-nouveau-commentaire"
							v-model="nouveauCommentaire"
							class="champ"
							rows="3"
							maxlength="10000"
							placeholder="Écrire un commentaire…"
						></textarea>
						<div class="ligne">
							<button
								type="button"
								role="switch"
								class="interrupteur"
								:aria-checked="visibiliteCommentaire === 'publique'"
								@click="
									visibiliteCommentaire =
										visibiliteCommentaire === 'publique'
											? 'interne'
											: 'publique'
								"
							>
								<span class="piste" aria-hidden="true"
									><span class="bouton-piste"></span
								></span>
								{{
									visibiliteCommentaire === 'publique'
										? 'Public : visible par le demandeur'
										: "Interne : visible par l'équipe seulement"
								}}
							</button>
							<button
								type="submit"
								class="bouton bouton-primaire"
								:disabled="envoiCommentaire || !nouveauCommentaire.trim()"
							>
								Envoyer
							</button>
						</div>
					</form>
				</section>

				<section class="panneau bloc" aria-labelledby="t-historique">
					<h2 id="t-historique">Historique</h2>
					<ol class="historique">
						<li v-for="(ligne, i) in historique" :key="i">
							<time :datetime="ligne.created_at" class="secondaire">{{
								dateHeureCourte(ligne.created_at)
							}}</time>
							<span
								><strong>{{ nomCourt(ligne.auteur.nom) }}</strong>
								{{ phraseHistorique(ligne, referentiels.types) }}</span
							>
						</li>
					</ol>
				</section>
			</div>

			<aside class="panneau lateral" aria-label="Propriétés du ticket">
				<div class="statut">
					<label class="libelle" for="t-statut">Statut</label>
					<select
						v-if="session.peutModifier"
						id="t-statut"
						class="champ"
						:value="ticket.statut"
						:style="{
							borderColor: definitionStatut(ticket.statut).couleur,
							background: `${definitionStatut(ticket.statut).couleur}14`,
						}"
						@change="surChoixStatut"
					>
						<option v-for="s in STATUTS" :key="s.code" :value="s.code">
							{{ s.libelle }}
						</option>
					</select>
					<p v-else id="t-statut">{{ definitionStatut(ticket.statut).libelle }}</p>
				</div>

				<dl class="proprietes">
					<div>
						<dt><label for="t-application">Application</label></dt>
						<dd>
							<select
								v-if="session.peutModifier"
								id="t-application"
								class="champ compact"
								:value="ticket.application.code"
								@change="
									changerApplication(($event.target as HTMLSelectElement).value)
								"
							>
								<option
									v-for="a in referentiels.applications.filter(
										(x) => x.active || x.code === ticket?.application.code,
									)"
									:key="a.code"
									:value="a.code"
								>
									{{ a.nom }}
								</option>
							</select>
							<template v-else>{{ ticket.application.nom }}</template>
						</dd>
					</div>
					<div>
						<dt><label for="t-categorie">Catégorie</label></dt>
						<dd>
							<select
								v-if="session.peutModifier"
								id="t-categorie"
								class="champ compact"
								:title="cheminCategorie"
								:value="ticket.categorie?.id ?? ''"
								@change="
									enregistrer({
										categorie_id: nombre(
											($event.target as HTMLSelectElement).value,
										),
									})
								"
							>
								<option value="">Aucune</option>
								<template v-for="c in categories" :key="c.id">
									<option :value="c.id">{{ c.nom }}</option>
									<option
										v-for="s in c.sous_categories"
										:key="s.id"
										:value="s.id"
									>
										{{ c.nom }} › {{ s.nom }}
									</option>
								</template>
							</select>
							<template v-else>{{ cheminCategorie }}</template>
						</dd>
					</div>
					<div>
						<dt><label for="t-priorite">Priorité</label></dt>
						<dd>
							<select
								v-if="session.peutModifier"
								id="t-priorite"
								class="champ compact"
								:value="ticket.priorite"
								@change="
									enregistrer({
										priorite: ($event.target as HTMLSelectElement)
											.value as Ticket['priorite'],
									})
								"
							>
								<option v-for="p in PRIORITES" :key="p.code" :value="p.code">
									{{ p.libelle }}
								</option>
							</select>
							<template v-else>{{ libellePriorite(ticket.priorite) }}</template>
						</dd>
					</div>
					<div>
						<dt><label for="t-estimation">Estimation</label></dt>
						<dd>
							<input
								v-if="session.peutModifier"
								id="t-estimation"
								v-model="estimationSaisie"
								class="champ compact"
								inputmode="decimal"
								placeholder="À estimer"
								@keydown.enter.prevent="($event.target as HTMLInputElement).blur()"
								@blur="validerEstimation"
							/><span v-if="session.peutModifier && estimationSaisie" class="unite"
								>h</span
							>
							<template v-else>{{ heures(ticket.estimation_heures) }}</template>
						</dd>
					</div>
					<div>
						<dt><label for="t-assigne">Assigné</label></dt>
						<dd>
							<select
								v-if="session.peutModifier"
								id="t-assigne"
								class="champ compact"
								:value="ticket.assigne?.id ?? ''"
								@change="
									enregistrer({
										assigne_id: nombre(
											($event.target as HTMLSelectElement).value,
										),
									})
								"
							>
								<option value="">Personne</option>
								<option v-for="m in referentiels.membres" :key="m.id" :value="m.id">
									{{ m.nom }}
								</option>
							</select>
							<template v-else>{{
								ticket.assigne ? nomCourt(ticket.assigne.nom) : '—'
							}}</template>
						</dd>
					</div>
					<div>
						<dt>Demandeur</dt>
						<dd>{{ ticket.demandeur.nom ?? '—' }}</dd>
					</div>
					<div>
						<dt>Source</dt>
						<dd>{{ ticket.source ?? 'Équipe' }}</dd>
					</div>
					<div>
						<dt>Créé le</dt>
						<dd>{{ date(ticket.created_at) }}</dd>
					</div>
					<div>
						<dt>Mis à jour</dt>
						<dd>{{ date(ticket.updated_at) }}</dd>
					</div>
				</dl>
			</aside>
		</div>

		<FormulaireTicket
			v-if="edition"
			:ticket="ticket"
			@enregistre="ticketModifie"
			@fermer="edition = false"
		/>
		<FenetreRefus
			v-if="refusDemande"
			:reference="ticket.reference"
			@confirmer="confirmerRefus"
			@annuler="refusDemande = false"
		/>
	</div>
</template>

<style scoped>
.message {
	max-width: 520px;
	padding: 24px;
}
.ariane {
	margin-bottom: 16px;
	color: var(--texte-2);
	font-size: 13px;
}
.ariane a {
	color: var(--texte-2);
}
.identite h1 {
	margin-top: 6px;
	font-size: 24px;
	font-weight: 700;
}
.titre-modifiable {
	padding: 0;
	border: none;
	border-radius: 4px;
	background: none;
	color: inherit;
	font: inherit;
	text-align: left;
	cursor: text;
}
.titre-modifiable:hover {
	background: #eef0f3;
}
.champ-titre {
	margin-top: 6px;
	font-size: 20px;
	font-weight: 600;
}
.ligne {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	justify-content: space-between;
	gap: 10px;
}
.identite .ligne {
	justify-content: flex-start;
}
.bouton-action {
	color: #fff;
	font-weight: 600;
}
.bouton-action:hover:not(:disabled) {
	filter: brightness(0.92);
}
.disposition {
	display: grid;
	grid-template-columns: minmax(0, 1fr) 300px;
	align-items: start;
	gap: 24px;
}
.principale {
	display: flex;
	flex-direction: column;
	gap: 20px;
}
.bloc {
	padding: 20px 22px;
}
.bloc h2 {
	margin-bottom: 12px;
	font-size: 16px;
	font-weight: 600;
}
.description,
.texte {
	margin: 0;
	white-space: pre-wrap;
	overflow-wrap: anywhere;
	color: var(--texte-2);
}
.secondaire {
	color: var(--texte-2);
}
.commentaires {
	margin: 0;
	padding: 0;
	list-style: none;
}
.commentaire {
	display: flex;
	align-items: flex-start;
	gap: 12px;
	margin-bottom: 16px;
}
.corps {
	flex: 1;
}
.auteur {
	margin: 0 0 2px;
	font-size: 13px;
}
.badge-public {
	margin-left: 8px;
	padding: 1px 8px;
	border-radius: 999px;
	background: var(--primaire-fond);
	color: var(--primaire-fonce);
	font-size: 12px;
	font-weight: 600;
}
.supprimer {
	border: none;
	color: var(--texte-3);
}
.ajout .ligne {
	margin-top: 10px;
}
.interrupteur {
	display: inline-flex;
	align-items: center;
	gap: 10px;
	min-height: 40px;
	padding: 0;
	border: none;
	background: none;
	color: var(--texte-2);
	font: inherit;
	cursor: pointer;
}
.piste {
	position: relative;
	width: 36px;
	height: 20px;
	border-radius: 999px;
	background: #d1d5db;
	transition: background 0.15s;
}
.bouton-piste {
	position: absolute;
	top: 2px;
	left: 2px;
	width: 16px;
	height: 16px;
	border-radius: 50%;
	background: #fff;
	transition: transform 0.15s;
}
.interrupteur[aria-checked='true'] .piste {
	background: var(--primaire);
}
.interrupteur[aria-checked='true'] .bouton-piste {
	transform: translateX(16px);
}
.historique {
	margin: 0;
	padding: 0;
	list-style: none;
}
.historique li {
	display: grid;
	grid-template-columns: 96px 1fr;
	gap: 12px;
	padding: 5px 0;
	color: var(--texte-2);
}
.historique strong {
	color: var(--texte);
}
.lateral {
	padding: 20px;
}
.statut {
	margin-bottom: 8px;
}
.proprietes {
	margin: 0;
}
.proprietes > div {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 12px;
	min-height: 48px;
	border-top: 1px solid #f0f1f3;
}
.proprietes dt {
	flex-shrink: 0;
	color: var(--texte-2);
}
.proprietes dd {
	display: flex;
	align-items: center;
	justify-content: flex-end;
	min-width: 0;
	margin: 0;
	text-align: right;
	font-weight: 500;
}
.unite {
	padding-right: 8px;
}
/* Valeurs modifiables affichées comme du texte (maquette), bordure au survol et au focus. */
.compact {
	max-width: 100%;
	overflow: hidden;
	text-overflow: ellipsis;
	white-space: nowrap;
	min-height: 40px;
	padding: 4px 8px;
	border-color: transparent;
	background-color: transparent;
	font-weight: 500;
	text-align: right;
	text-align-last: right;
	cursor: pointer;
}
.compact:hover,
.compact:focus {
	border-color: #d1d5db;
	background-color: var(--surface);
}
input.compact {
	max-width: 110px;
	cursor: text;
}
@media (max-width: 1100px) {
	.disposition {
		grid-template-columns: 1fr;
	}
}
</style>
