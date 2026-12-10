<script setup lang="ts">
// Services clients de l'API et leurs clés (§ 8.2 et § 12.7) : création,
// abilities, affichage unique du jeton, révocation, dernière utilisation.
import { onMounted, ref } from 'vue'
import * as api from '@/api/administration'
import { erreursValidation, messageErreur } from '@/api/client'
import FenetreSecret from '@/components/administration/FenetreSecret.vue'
import FenetreModale from '@/components/communs/FenetreModale.vue'
import { mettreAJour } from '@/domaine/listes'
import { dateHeureCommentaire, date } from '@/domaine/format'
import { useNotificationsStore } from '@/stores/notifications'
import { useReferentielsStore } from '@/stores/referentiels'
import type { Ability, Jeton, ServiceApi } from '@/types/api'

/** Abilities du § 8.2. */
const ABILITIES: { code: Ability; libelle: string }[] = [
	{
		code: 'tickets:create',
		libelle: 'Créer des tickets (arrivent « À trier », avec la source du service)',
	},
	{
		code: 'tickets:read-own',
		libelle: 'Lire les demandes de sa source (« Mes demandes », vue publique)',
	},
	{ code: 'comments:create', libelle: 'Commenter publiquement les tickets de sa source' },
	{
		code: 'tickets:read',
		libelle: 'Lire tous les tickets en vue complète (services de confiance seulement)',
	},
]

const notifications = useNotificationsStore()
const referentiels = useReferentielsStore()

const liste = ref<ServiceApi[]>([])
const ouvert = ref<number | null>(null)
const cles = ref<Jeton[]>([])
const nouveauService = ref<{
	nom: string
	source: string
	application_defaut: string | null
} | null>(null)
const nouvelleCle = ref<{ nom: string; abilities: Ability[] } | null>(null)
const erreurs = ref<Record<string, string[]>>({})
const secret = ref<{ titre: string; valeur: string } | null>(null)

async function charger(): Promise<void> {
	try {
		liste.value = await api.services()
	} catch (erreur) {
		notifications.erreur(messageErreur(erreur))
	}
}

onMounted(() => {
	referentiels.charger().catch((e) => notifications.erreur(messageErreur(e)))
	void charger()
})

async function ouvrir(service: ServiceApi): Promise<void> {
	if (ouvert.value === service.id) {
		ouvert.value = null
		return
	}
	ouvert.value = service.id
	await chargerCles()
}

async function chargerCles(): Promise<void> {
	if (ouvert.value === null) return
	try {
		cles.value = await api.jetons(ouvert.value)
	} catch (erreur) {
		notifications.erreur(messageErreur(erreur))
	}
}

async function creerService(): Promise<void> {
	erreurs.value = {}
	try {
		const service = await api.creerService(nouveauService.value!)
		nouveauService.value = null
		notifications.succes(`Service ${service.nom} créé.`)
		await charger()
		ouvert.value = service.id
		await chargerCles()
	} catch (erreur) {
		erreurs.value = erreursValidation(erreur) ?? {}
		if (!Object.keys(erreurs.value).length) notifications.erreur(messageErreur(erreur))
	}
}

async function modifier(service: ServiceApi, donnees: Partial<ServiceApi>): Promise<void> {
	try {
		mettreAJour(liste.value, await api.modifierService(service.id, donnees))
		notifications.succes(`Service ${service.nom} mis à jour.`)
	} catch (erreur) {
		notifications.erreur(messageErreur(erreur))
		await charger()
	}
}

async function creerCle(service: ServiceApi): Promise<void> {
	erreurs.value = {}
	try {
		const { nom, abilities } = nouvelleCle.value!
		const { enClair } = await api.creerJeton(service.id, nom, abilities)
		nouvelleCle.value = null
		secret.value = { titre: `Clé d'API « ${nom} » de ${service.nom}`, valeur: enClair }
		await Promise.all([chargerCles(), charger()])
	} catch (erreur) {
		erreurs.value = erreursValidation(erreur) ?? {}
		if (!Object.keys(erreurs.value).length) notifications.erreur(messageErreur(erreur))
	}
}

async function revoquer(service: ServiceApi, cle: Jeton): Promise<void> {
	if (
		!window.confirm(
			`Révoquer la clé « ${cle.nom} » ? ${service.nom} ne pourra plus l'utiliser.`,
		)
	)
		return
	try {
		await api.revoquerJeton(service.id, cle.id)
		notifications.succes(`Clé « ${cle.nom} » révoquée.`)
		await Promise.all([chargerCles(), charger()])
	} catch (erreur) {
		notifications.erreur(messageErreur(erreur))
	}
}
</script>

<template>
	<section class="panneau bloc" aria-labelledby="titre-services">
		<div class="entete-bloc">
			<div>
				<h2 id="titre-services">Services</h2>
				<p class="texte-secondaire">
					Les autres applications (CRM, Guides…) appellent l'API avec une clé
					<code>Authorization: Bearer …</code>.
				</p>
			</div>
			<button
				type="button"
				class="bouton bouton-primaire"
				@click="nouveauService = { nom: '', source: '', application_defaut: null }"
			>
				+ Nouveau service
			</button>
		</div>

		<table class="table-simple">
			<thead>
				<tr>
					<th scope="col">Service</th>
					<th scope="col">Source</th>
					<th scope="col">Application par défaut</th>
					<th scope="col">Clés</th>
					<th scope="col">État</th>
					<th scope="col" class="a-droite">Actions</th>
				</tr>
			</thead>
			<tbody>
				<template v-for="s in liste" :key="s.id">
					<tr>
						<td>{{ s.nom }}</td>
						<td>
							<code>{{ s.source }}</code>
						</td>
						<td>
							<label class="visuellement-cache" :for="`app-${s.id}`"
								>Application par défaut de {{ s.nom }}</label
							>
							<select
								:id="`app-${s.id}`"
								class="champ compact"
								:value="s.application_defaut ?? ''"
								@change="
									modifier(s, {
										application_defaut:
											($event.target as HTMLSelectElement).value || null,
									})
								"
							>
								<option value="">Aucune</option>
								<option
									v-for="a in referentiels.applications"
									:key="a.code"
									:value="a.code"
								>
									{{ a.nom }}
								</option>
							</select>
						</td>
						<td>{{ s.nombre_jetons }}</td>
						<td>
							<span class="etiquette" :class="{ succes: s.actif }">{{
								s.actif ? 'Actif' : 'Désactivé'
							}}</span>
						</td>
						<td class="a-droite">
							<div class="actions fin">
								<button
									type="button"
									class="bouton bouton-petit"
									:aria-expanded="ouvert === s.id"
									:aria-controls="`cles-${s.id}`"
									@click="ouvrir(s)"
								>
									Clés d'API
								</button>
								<button
									type="button"
									class="bouton bouton-petit"
									:class="{ 'bouton-danger': s.actif }"
									@click="modifier(s, { actif: !s.actif })"
								>
									{{ s.actif ? 'Désactiver' : 'Réactiver' }}
								</button>
							</div>
						</td>
					</tr>
					<tr v-if="ouvert === s.id" :id="`cles-${s.id}`" class="cles">
						<td colspan="6">
							<div class="entete-bloc">
								<h3>Clés d'API de {{ s.nom }}</h3>
								<button
									type="button"
									class="bouton bouton-petit"
									@click="
										nouvelleCle = {
											nom: '',
											abilities: [
												'tickets:create',
												'tickets:read-own',
												'comments:create',
											],
										}
									"
								>
									+ Nouvelle clé
								</button>
							</div>
							<table class="table-simple">
								<thead>
									<tr>
										<th scope="col">Nom</th>
										<th scope="col">Droits</th>
										<th scope="col">Créée le</th>
										<th scope="col">Dernière utilisation</th>
										<th scope="col" class="a-droite">Actions</th>
									</tr>
								</thead>
								<tbody>
									<tr v-for="c in cles" :key="c.id">
										<td>{{ c.nom }}</td>
										<td>
											<span
												v-for="a in c.abilities"
												:key="a"
												class="etiquette droit"
												>{{ a }}</span
											>
										</td>
										<td>{{ date(c.created_at) }}</td>
										<td>
											{{
												c.derniere_utilisation
													? dateHeureCommentaire(c.derniere_utilisation)
													: 'Jamais'
											}}
										</td>
										<td class="a-droite">
											<button
												type="button"
												class="bouton bouton-petit bouton-danger"
												@click="revoquer(s, c)"
											>
												Révoquer
											</button>
										</td>
									</tr>
									<tr v-if="!cles.length">
										<td colspan="5" class="texte-secondaire">
											Aucune clé : le service ne peut pas appeler l'API.
										</td>
									</tr>
								</tbody>
							</table>

							<FenetreModale
								v-if="nouvelleCle"
								:titre="`Nouvelle clé pour ${s.nom}`"
								large
								@fermer="nouvelleCle = null"
							>
								<form @submit.prevent="creerCle(s)">
									<label class="libelle" for="cle-nom"
										>Nom de la clé (ex. production)</label
									>
									<input
										id="cle-nom"
										v-model="nouvelleCle.nom"
										class="champ"
										required
										maxlength="100"
									/>
									<p v-if="erreurs.nom" class="erreur-champ">
										{{ erreurs.nom[0] }}
									</p>
									<fieldset class="droits">
										<legend class="libelle">Droits (abilities)</legend>
										<label v-for="a in ABILITIES" :key="a.code" class="choix">
											<input
												v-model="nouvelleCle.abilities"
												type="checkbox"
												:value="a.code"
											/>
											<span
												><code>{{ a.code }}</code> — {{ a.libelle }}</span
											>
										</label>
									</fieldset>
									<p v-if="erreurs.abilities" class="erreur-champ">
										{{ erreurs.abilities[0] }}
									</p>
									<div class="actions pied">
										<button
											type="button"
											class="bouton"
											@click="nouvelleCle = null"
										>
											Annuler
										</button>
										<button
											type="submit"
											class="bouton bouton-primaire"
											:disabled="!nouvelleCle.abilities.length"
										>
											Créer la clé
										</button>
									</div>
								</form>
							</FenetreModale>
						</td>
					</tr>
				</template>
				<tr v-if="!liste.length">
					<td colspan="6" class="texte-secondaire">Aucun service.</td>
				</tr>
			</tbody>
		</table>
	</section>

	<FenetreModale v-if="nouveauService" titre="Nouveau service" @fermer="nouveauService = null">
		<form @submit.prevent="creerService">
			<label class="libelle" for="ns-nom">Nom (ex. CRM)</label>
			<input
				id="ns-nom"
				v-model="nouveauService.nom"
				class="champ"
				required
				maxlength="100"
			/>
			<p v-if="erreurs.nom" class="erreur-champ">{{ erreurs.nom[0] }}</p>
			<label class="libelle espace" for="ns-source">Source (ex. crm)</label>
			<input
				id="ns-source"
				v-model="nouveauService.source"
				class="champ"
				required
				maxlength="50"
			/>
			<p v-if="erreurs.source" class="erreur-champ">{{ erreurs.source[0] }}</p>
			<p class="texte-secondaire">
				Recopiée dans les tickets du service et dans ses URL : elle ne pourra plus être
				modifiée.
			</p>
			<label class="libelle espace" for="ns-app"
				>Application par défaut des tickets créés</label
			>
			<select id="ns-app" v-model="nouveauService.application_defaut" class="champ">
				<option :value="null">Aucune</option>
				<option v-for="a in referentiels.applications" :key="a.code" :value="a.code">
					{{ a.nom }}
				</option>
			</select>
			<div class="actions pied">
				<button type="button" class="bouton" @click="nouveauService = null">Annuler</button>
				<button type="submit" class="bouton bouton-primaire">Créer le service</button>
			</div>
		</form>
	</FenetreModale>

	<FenetreSecret
		v-if="secret"
		:titre="secret.titre"
		libelle="Clé d'API"
		:valeur="secret.valeur"
		consigne="Enregistrez-la dans la configuration (.env) de l'application cliente."
		@fermer="secret = null"
	/>
</template>

<style scoped>
.bloc {
	padding: 20px 22px;
}
.entete-bloc {
	display: flex;
	align-items: flex-start;
	justify-content: space-between;
	gap: 12px;
	margin-bottom: 12px;
}
.entete-bloc h2,
.entete-bloc h3 {
	font-size: 16px;
}
.entete-bloc p {
	margin: 4px 0 0;
}
.compact {
	width: auto;
	min-height: 32px;
	padding: 2px 8px;
}
.fin {
	justify-content: flex-end;
}
.cles > td {
	padding: 16px;
	background: #f9fafb;
}
.droit {
	margin: 2px 4px 2px 0;
	font-family: ui-monospace, Consolas, monospace;
	font-weight: 500;
}
.droits {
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
</style>
