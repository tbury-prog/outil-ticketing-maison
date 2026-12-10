<script setup lang="ts">
// Webhooks (§ 9 et § 12.7) : URL, événements, service, activation, secret
// généré (affiché une fois), journal des livraisons avec « Renvoyer ».
import { computed, onMounted, ref } from 'vue'
import * as api from '@/api/administration'
import type { DonneesWebhook } from '@/api/administration'
import { erreursValidation, messageErreur } from '@/api/client'
import FenetreSecret from '@/components/administration/FenetreSecret.vue'
import FenetreModale from '@/components/communs/FenetreModale.vue'
import { mettreAJour } from '@/domaine/listes'
import { dateHeureCommentaire } from '@/domaine/format'
import { useNotificationsStore } from '@/stores/notifications'
import type { EvenementWebhook, Livraison, ServiceApi, Webhook } from '@/types/api'

const EVENEMENTS: { code: EvenementWebhook; libelle: string }[] = [
	{ code: 'ticket.cree', libelle: 'Ticket créé' },
	{ code: 'ticket.statut_change', libelle: 'Statut changé (interne et public)' },
	{ code: 'commentaire.public_ajoute', libelle: 'Commentaire public ajouté' },
]
const ETATS: Record<Livraison['etat'], { libelle: string; classe: string }> = {
	livree: { libelle: 'Livrée', classe: 'succes' },
	en_attente: { libelle: 'En attente', classe: 'attente' },
	echec: { libelle: 'Échec', classe: 'danger' },
}

const notifications = useNotificationsStore()

const liste = ref<Webhook[]>([])
const services = ref<ServiceApi[]>([])
const edition = ref<{ id: number | null; donnees: DonneesWebhook } | null>(null)
const erreurs = ref<Record<string, string[]>>({})
const secret = ref<{ titre: string; valeur: string } | null>(null)
const journal = ref<{
	webhook: Webhook
	livraisons: Livraison[]
	page: number
	total: number
} | null>(null)

const pagesJournal = computed(() =>
	journal.value ? Math.max(1, Math.ceil(journal.value.total / 20)) : 1,
)

async function charger(): Promise<void> {
	try {
		;[liste.value, services.value] = await Promise.all([api.webhooks(), api.services()])
	} catch (erreur) {
		notifications.erreur(messageErreur(erreur))
	}
}

onMounted(charger)

function nouveau(): void {
	erreurs.value = {}
	edition.value = {
		id: null,
		donnees: {
			url: '',
			evenements: ['ticket.statut_change', 'commentaire.public_ajoute'],
			service_id: null,
			actif: true,
		},
	}
}

function modifier(webhook: Webhook): void {
	erreurs.value = {}
	edition.value = {
		id: webhook.id,
		donnees: {
			url: webhook.url,
			evenements: [...webhook.evenements],
			service_id: webhook.service?.id ?? null,
			actif: webhook.actif,
		},
	}
}

async function enregistrer(): Promise<void> {
	const { id, donnees } = edition.value!
	erreurs.value = {}
	try {
		if (id === null) {
			const { secret: valeur } = await api.creerWebhook(donnees)
			secret.value = { titre: 'Webhook créé', valeur }
		} else {
			await api.modifierWebhook(id, donnees)
			notifications.succes('Webhook mis à jour.')
		}
		edition.value = null
		await charger()
	} catch (erreur) {
		erreurs.value = erreursValidation(erreur) ?? {}
		if (!Object.keys(erreurs.value).length) notifications.erreur(messageErreur(erreur))
	}
}

async function basculer(webhook: Webhook): Promise<void> {
	try {
		mettreAJour(liste.value, await api.modifierWebhook(webhook.id, { actif: !webhook.actif }))
	} catch (erreur) {
		notifications.erreur(messageErreur(erreur))
	}
}

async function regenerer(webhook: Webhook): Promise<void> {
	if (
		!window.confirm(
			"Générer un nouveau secret ? L'application qui reçoit ce webhook devra utiliser le nouveau.",
		)
	)
		return
	try {
		secret.value = {
			titre: 'Nouveau secret du webhook',
			valeur: await api.regenererSecret(webhook.id),
		}
	} catch (erreur) {
		notifications.erreur(messageErreur(erreur))
	}
}

async function supprimer(webhook: Webhook): Promise<void> {
	if (!window.confirm(`Supprimer le webhook vers ${webhook.url} et son journal ?`)) return
	try {
		await api.supprimerWebhook(webhook.id)
		notifications.succes('Webhook supprimé.')
		if (journal.value?.webhook.id === webhook.id) journal.value = null
		await charger()
	} catch (erreur) {
		notifications.erreur(messageErreur(erreur))
	}
}

async function ouvrirJournal(webhook: Webhook, page = 1): Promise<void> {
	try {
		const resultat = await api.livraisons(webhook.id, page)
		journal.value = { webhook, livraisons: resultat.data, page, total: resultat.meta.total }
	} catch (erreur) {
		notifications.erreur(messageErreur(erreur))
	}
}

async function renvoyer(livraison: Livraison): Promise<void> {
	const webhook = journal.value!.webhook
	try {
		await api.renvoyerLivraison(webhook.id, livraison.id)
		notifications.succes('Livraison renvoyée : elle apparaît en tête du journal.')
		await Promise.all([ouvrirJournal(webhook, 1), charger()])
	} catch (erreur) {
		notifications.erreur(messageErreur(erreur))
	}
}

const libelleEvenement = (code: EvenementWebhook) =>
	EVENEMENTS.find((e) => e.code === code)?.libelle ?? code
const json = (valeur: unknown) => JSON.stringify(valeur, null, 2)
</script>

<template>
	<section class="panneau bloc" aria-labelledby="titre-webhooks">
		<div class="entete-bloc">
			<div>
				<h2 id="titre-webhooks">Webhooks</h2>
				<p class="texte-secondaire">
					Appels envoyés aux autres applications, signés par l'en-tête
					<code>X-Tickets-Signature</code> (HMAC-SHA256 du corps avec le secret).
				</p>
			</div>
			<button type="button" class="bouton bouton-primaire" @click="nouveau">
				+ Nouveau webhook
			</button>
		</div>

		<table class="table-simple">
			<thead>
				<tr>
					<th scope="col">URL</th>
					<th scope="col">Service</th>
					<th scope="col">Événements</th>
					<th scope="col">Dernier envoi</th>
					<th scope="col">État</th>
					<th scope="col" class="a-droite">Actions</th>
				</tr>
			</thead>
			<tbody>
				<tr v-for="w in liste" :key="w.id">
					<td class="url">{{ w.url }}</td>
					<td>{{ w.service ? w.service.nom : 'Tous les tickets' }}</td>
					<td>
						<span v-for="e in w.evenements" :key="e" class="etiquette evenement">{{
							e
						}}</span>
					</td>
					<td>
						<template v-if="w.derniere_livraison">
							<span
								class="etiquette"
								:class="ETATS[w.derniere_livraison.etat].classe"
							>
								{{ ETATS[w.derniere_livraison.etat].libelle }}
							</span>
							<span class="texte-secondaire">
								{{ dateHeureCommentaire(w.derniere_livraison.created_at) }}</span
							>
						</template>
						<span v-else class="texte-secondaire">Aucun</span>
					</td>
					<td>
						<span class="etiquette" :class="{ succes: w.actif }">{{
							w.actif ? 'Actif' : 'Désactivé'
						}}</span>
					</td>
					<td class="a-droite">
						<div class="actions fin">
							<button
								type="button"
								class="bouton bouton-petit"
								@click="ouvrirJournal(w)"
							>
								Journal
							</button>
							<button type="button" class="bouton bouton-petit" @click="modifier(w)">
								Modifier
							</button>
							<button type="button" class="bouton bouton-petit" @click="basculer(w)">
								{{ w.actif ? 'Désactiver' : 'Activer' }}
							</button>
							<button type="button" class="bouton bouton-petit" @click="regenerer(w)">
								Nouveau secret
							</button>
							<button
								type="button"
								class="bouton bouton-petit bouton-danger"
								@click="supprimer(w)"
							>
								Supprimer
							</button>
						</div>
					</td>
				</tr>
				<tr v-if="!liste.length">
					<td colspan="6" class="texte-secondaire">Aucun webhook.</td>
				</tr>
			</tbody>
		</table>
	</section>

	<section v-if="journal" class="panneau bloc journal" aria-labelledby="titre-journal">
		<div class="entete-bloc">
			<div>
				<h2 id="titre-journal">Journal des livraisons</h2>
				<p class="texte-secondaire">
					{{ journal.webhook.url }} · {{ journal.total }} envoi(s)
				</p>
			</div>
			<button type="button" class="bouton bouton-petit" @click="journal = null">
				Fermer le journal
			</button>
		</div>
		<table class="table-simple">
			<thead>
				<tr>
					<th scope="col">Date</th>
					<th scope="col">Événement</th>
					<th scope="col">État</th>
					<th scope="col">HTTP</th>
					<th scope="col">Tentatives</th>
					<th scope="col">Détail</th>
					<th scope="col" class="a-droite">Actions</th>
				</tr>
			</thead>
			<tbody>
				<tr v-for="l in journal.livraisons" :key="l.id">
					<td>{{ dateHeureCommentaire(l.created_at) }}</td>
					<td>{{ libelleEvenement(l.evenement) }}</td>
					<td>
						<span class="etiquette" :class="ETATS[l.etat].classe">{{
							ETATS[l.etat].libelle
						}}</span>
					</td>
					<td>{{ l.statut_http ?? '—' }}</td>
					<td>{{ l.tentatives }}</td>
					<td class="detail">
						<p v-if="l.derniere_erreur" class="erreur">{{ l.derniere_erreur }}</p>
						<details>
							<summary>Charge utile</summary>
							<pre>{{ json(l.payload) }}</pre>
						</details>
					</td>
					<td class="a-droite">
						<button
							type="button"
							class="bouton bouton-petit"
							:disabled="!journal.webhook.actif"
							:title="
								journal.webhook.actif
									? undefined
									: 'Activez le webhook pour renvoyer'
							"
							@click="renvoyer(l)"
						>
							Renvoyer
						</button>
					</td>
				</tr>
				<tr v-if="!journal.livraisons.length">
					<td colspan="7" class="texte-secondaire">Aucun envoi pour l'instant.</td>
				</tr>
			</tbody>
		</table>
		<nav v-if="pagesJournal > 1" class="pagination" aria-label="Pages du journal">
			<button
				type="button"
				class="bouton bouton-petit"
				:disabled="journal.page <= 1"
				@click="ouvrirJournal(journal.webhook, journal.page - 1)"
			>
				Précédent
			</button>
			<span>Page {{ journal.page }} sur {{ pagesJournal }}</span>
			<button
				type="button"
				class="bouton bouton-petit"
				:disabled="journal.page >= pagesJournal"
				@click="ouvrirJournal(journal.webhook, journal.page + 1)"
			>
				Suivant
			</button>
		</nav>
	</section>

	<FenetreModale
		v-if="edition"
		:titre="edition.id === null ? 'Nouveau webhook' : 'Modifier le webhook'"
		large
		@fermer="edition = null"
	>
		<form @submit.prevent="enregistrer">
			<label class="libelle" for="w-url">URL appelée (POST)</label>
			<input
				id="w-url"
				v-model="edition.donnees.url"
				class="champ"
				type="url"
				required
				maxlength="500"
				placeholder="https://crm.exemple.fr/webhooks/tickets"
			/>
			<p v-if="erreurs.url" class="erreur-champ">{{ erreurs.url[0] }}</p>

			<label class="libelle espace" for="w-service">Tickets concernés</label>
			<select id="w-service" v-model="edition.donnees.service_id" class="champ">
				<option :value="null">Tous les tickets</option>
				<option v-for="s in services" :key="s.id" :value="s.id">
					Seulement ceux du service {{ s.nom }} (source {{ s.source }})
				</option>
			</select>

			<fieldset class="evenements">
				<legend class="libelle">Événements</legend>
				<label v-for="e in EVENEMENTS" :key="e.code" class="choix">
					<input v-model="edition.donnees.evenements" type="checkbox" :value="e.code" />
					<span
						><code>{{ e.code }}</code> — {{ e.libelle }}</span
					>
				</label>
			</fieldset>
			<p v-if="erreurs.evenements" class="erreur-champ">{{ erreurs.evenements[0] }}</p>

			<label class="choix espace">
				<input v-model="edition.donnees.actif" type="checkbox" />
				<span>Actif</span>
			</label>
			<p v-if="edition.id === null" class="texte-secondaire">
				Un secret de signature sera généré et affiché une seule fois.
			</p>
			<div class="actions pied">
				<button type="button" class="bouton" @click="edition = null">Annuler</button>
				<button
					type="submit"
					class="bouton bouton-primaire"
					:disabled="!edition.donnees.evenements.length"
				>
					Enregistrer
				</button>
			</div>
		</form>
	</FenetreModale>

	<FenetreSecret
		v-if="secret"
		:titre="secret.titre"
		libelle="Secret de signature"
		:valeur="secret.valeur"
		consigne="L'application qui reçoit les appels s'en sert pour vérifier l'en-tête X-Tickets-Signature."
		@fermer="secret = null"
	/>
</template>

<style scoped>
.bloc {
	padding: 20px 22px;
}
.journal {
	margin-top: 16px;
}
.entete-bloc {
	display: flex;
	align-items: flex-start;
	justify-content: space-between;
	gap: 12px;
	margin-bottom: 12px;
}
.entete-bloc h2 {
	font-size: 16px;
}
.entete-bloc p {
	margin: 4px 0 0;
}
.url {
	max-width: 280px;
	overflow-wrap: anywhere;
	font-family: ui-monospace, Consolas, monospace;
	font-size: 13px;
}
.evenement {
	margin: 2px 4px 2px 0;
	font-family: ui-monospace, Consolas, monospace;
	font-weight: 500;
}
.fin {
	justify-content: flex-end;
}
.detail {
	max-width: 360px;
}
.detail .erreur {
	margin: 0 0 4px;
	color: var(--danger);
	font-size: 13px;
	overflow-wrap: anywhere;
}
.detail pre {
	max-height: 240px;
	margin: 6px 0 0;
	padding: 8px;
	overflow: auto;
	border-radius: var(--rayon-champ);
	background: #f3f4f6;
	font-size: 12px;
}
.evenements {
	display: flex;
	flex-direction: column;
	gap: 8px;
	margin: 16px 0 0;
	padding: 0;
	border: none;
}
.choix {
	display: flex;
	align-items: flex-start;
	gap: 8px;
	min-height: 32px;
}
.choix input {
	margin-top: 3px;
}
.espace {
	margin-top: 14px;
}
.pied {
	justify-content: flex-end;
	margin-top: 20px;
}
.pagination {
	display: flex;
	align-items: center;
	justify-content: flex-end;
	gap: 12px;
	margin-top: 12px;
}
</style>
