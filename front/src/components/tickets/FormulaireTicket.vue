<script setup lang="ts">
// Création (« + Nouveau ticket ») et modification (« Modifier ») d'un ticket.
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { erreursValidation, messageErreur } from '@/api/client'
import * as api from '@/api/tickets'
import type { DonneesTicket } from '@/api/tickets'
import FenetreModale from '@/components/communs/FenetreModale.vue'
import { PRIORITES, STATUTS } from '@/domaine/referentiel'
import { useReferentielsStore } from '@/stores/referentiels'
import { useSessionStore } from '@/stores/session'
import type { Categorie, PrioriteTicket, StatutTicket, Ticket, TypeTicket } from '@/types/api'

const props = defineProps<{ ticket?: Ticket; applicationParDefaut?: string | null }>()
const emit = defineEmits<{ enregistre: [ticket: Ticket]; fermer: [] }>()

const referentiels = useReferentielsStore()
const session = useSessionStore()
const creation = !props.ticket

const formulaire = reactive({
	application: props.ticket?.application.code ?? props.applicationParDefaut ?? '',
	type: (props.ticket?.type ?? '') as TypeTicket,
	titre: props.ticket?.titre ?? '',
	description: props.ticket?.description ?? '',
	priorite: (props.ticket?.priorite ?? 'normale') as PrioriteTicket,
	statut: 'a_faire' as StatutTicket,
	estimation: props.ticket?.estimation_heures?.toString() ?? '',
	categorie: props.ticket?.categorie?.id ?? (null as number | null),
	assigne: props.ticket?.assigne?.id ?? (null as number | null),
	// Par défaut, le demandeur d'un ticket créé par l'équipe est la personne qui le crée.
	demandeurNom: session.utilisateur?.nom ?? '',
	demandeurEmail: '',
	commentaireRefus: '',
})
const categories = ref<Categorie[]>([])
const erreurs = ref<Record<string, string[]>>({})
const erreurGenerale = ref('')
const envoi = ref(false)
/** Référentiels chargés et application choisie : le formulaire peut être envoyé. */
const pret = ref(false)

/** Types actifs, plus le type actuel du ticket s'il a été désactivé depuis. */
const typesProposes = computed(() =>
	referentiels.types.filter((t) => t.active || t.code === props.ticket?.type),
)

const applicationsActives = computed(() =>
	referentiels.applications.filter((a) => a.active || a.code === props.ticket?.application.code),
)

async function chargerCategories(): Promise<void> {
	categories.value = formulaire.application
		? await referentiels.categories(formulaire.application)
		: []
}

onMounted(async () => {
	try {
		await referentiels.charger()
	} catch (e) {
		erreurGenerale.value = messageErreur(e)
		return
	}
	if (!formulaire.application) formulaire.application = applicationsActives.value[0]?.code ?? ''
	if (!formulaire.type) formulaire.type = typesProposes.value[0]?.code ?? ''
	pret.value = true
	await chargerCategories()
})

watch(
	() => formulaire.application,
	async (nouvelle, ancienne) => {
		if (ancienne !== undefined && nouvelle !== ancienne) formulaire.categorie = null
		await chargerCategories()
	},
)

function donnees(): DonneesTicket {
	const estimation =
		formulaire.estimation === '' ? null : Number(formulaire.estimation.replace(',', '.'))
	const d: DonneesTicket = {
		application: formulaire.application,
		type: formulaire.type,
		titre: formulaire.titre,
		description: formulaire.description || null,
		priorite: formulaire.priorite,
		estimation_heures: estimation,
		categorie_id: formulaire.categorie,
		assigne_id: formulaire.assigne,
	}
	if (creation) {
		d.statut = formulaire.statut
		d.demandeur = {
			nom: formulaire.demandeurNom || null,
			email: formulaire.demandeurEmail || null,
		}
		if (formulaire.statut === 'refuse') d.commentaire_refus = formulaire.commentaireRefus
	}
	return d
}

async function enregistrer(): Promise<void> {
	envoi.value = true
	erreurs.value = {}
	erreurGenerale.value = ''
	try {
		const ticket = creation
			? await api.creer(donnees())
			: await api.modifier(props.ticket!.reference, donnees())
		emit('enregistre', ticket)
	} catch (erreur) {
		const parChamp = erreursValidation(erreur)
		if (parChamp) erreurs.value = parChamp
		else erreurGenerale.value = messageErreur(erreur)
	} finally {
		envoi.value = false
	}
}

function erreur(champ: string): string | undefined {
	return erreurs.value[champ]?.[0]
}
</script>

<template>
	<FenetreModale
		:titre="creation ? 'Nouveau ticket' : `Modifier ${ticket?.reference}`"
		large
		@fermer="emit('fermer')"
	>
		<form class="grille" novalidate @submit.prevent="enregistrer">
			<div class="pleine">
				<label class="libelle" for="f-titre">Titre</label>
				<input
					id="f-titre"
					v-model="formulaire.titre"
					class="champ"
					maxlength="200"
					required
					autofocus
					:aria-invalid="!!erreur('titre')"
				/>
				<p v-if="erreur('titre')" class="erreur-champ">{{ erreur('titre') }}</p>
			</div>

			<div>
				<label class="libelle" for="f-application">Application</label>
				<select
					id="f-application"
					v-model="formulaire.application"
					class="champ"
					:aria-invalid="!!erreur('application')"
				>
					<option v-for="a in applicationsActives" :key="a.code" :value="a.code">
						{{ a.nom }}
					</option>
				</select>
				<p v-if="erreur('application')" class="erreur-champ">{{ erreur('application') }}</p>
			</div>

			<div>
				<label class="libelle" for="f-categorie">Catégorie</label>
				<select
					id="f-categorie"
					v-model="formulaire.categorie"
					class="champ"
					:aria-invalid="!!erreur('categorie_id')"
				>
					<option :value="null">Aucune</option>
					<template v-for="c in categories" :key="c.id">
						<option v-if="!c.sous_categories?.length" :value="c.id">{{ c.nom }}</option>
						<optgroup v-else :label="c.nom">
							<option :value="c.id">{{ c.nom }} (général)</option>
							<option v-for="s in c.sous_categories" :key="s.id" :value="s.id">
								{{ c.nom }} › {{ s.nom }}
							</option>
						</optgroup>
					</template>
				</select>
				<p v-if="erreur('categorie_id')" class="erreur-champ">
					{{ erreur('categorie_id') }}
				</p>
			</div>

			<fieldset class="pleine types">
				<legend class="libelle">Type</legend>
				<label v-for="t in typesProposes" :key="t.code" class="choix">
					<input v-model="formulaire.type" type="radio" name="type" :value="t.code" />
					{{ t.libelle }}
				</label>
			</fieldset>

			<div class="pleine">
				<label class="libelle" for="f-description">Description</label>
				<textarea
					id="f-description"
					v-model="formulaire.description"
					class="champ"
					rows="6"
					maxlength="20000"
					placeholder="Contexte, comportement attendu, étapes pour reproduire…"
				></textarea>
				<p v-if="erreur('description')" class="erreur-champ">{{ erreur('description') }}</p>
			</div>

			<div>
				<label class="libelle" for="f-priorite">Priorité</label>
				<select id="f-priorite" v-model="formulaire.priorite" class="champ">
					<option v-for="p in PRIORITES" :key="p.code" :value="p.code">
						{{ p.libelle }}
					</option>
				</select>
			</div>

			<div>
				<label class="libelle" for="f-estimation">Estimation (heures, par 0,5)</label>
				<input
					id="f-estimation"
					v-model="formulaire.estimation"
					class="champ"
					inputmode="decimal"
					placeholder="À estimer"
					:aria-invalid="!!erreur('estimation_heures')"
				/>
				<p v-if="erreur('estimation_heures')" class="erreur-champ">
					{{ erreur('estimation_heures') }}
				</p>
			</div>

			<div>
				<label class="libelle" for="f-assigne">Assigné</label>
				<select id="f-assigne" v-model="formulaire.assigne" class="champ">
					<option :value="null">Personne</option>
					<option v-for="m in referentiels.membres" :key="m.id" :value="m.id">
						{{ m.nom }}
					</option>
				</select>
			</div>

			<template v-if="creation">
				<div>
					<label class="libelle" for="f-statut">Statut</label>
					<select id="f-statut" v-model="formulaire.statut" class="champ">
						<option v-for="s in STATUTS" :key="s.code" :value="s.code">
							{{ s.libelle }}
						</option>
					</select>
				</div>
				<div v-if="formulaire.statut === 'refuse'" class="pleine">
					<label class="libelle" for="f-refus"
						>Commentaire public expliquant le refus</label
					>
					<textarea
						id="f-refus"
						v-model="formulaire.commentaireRefus"
						class="champ"
						rows="3"
					></textarea>
					<p v-if="erreur('commentaire_refus')" class="erreur-champ">
						{{ erreur('commentaire_refus') }}
					</p>
				</div>
				<div>
					<label class="libelle" for="f-demandeur">Demandeur</label>
					<input
						id="f-demandeur"
						v-model="formulaire.demandeurNom"
						class="champ"
						maxlength="150"
					/>
				</div>
				<div>
					<label class="libelle" for="f-email">E-mail du demandeur (facultatif)</label>
					<input
						id="f-email"
						v-model="formulaire.demandeurEmail"
						type="email"
						class="champ"
						maxlength="255"
					/>
					<p v-if="erreur('demandeur.email')" class="erreur-champ">
						{{ erreur('demandeur.email') }}
					</p>
				</div>
			</template>

			<p v-if="erreurGenerale" class="pleine erreur-champ" role="alert">
				{{ erreurGenerale }}
			</p>

			<div class="pleine actions pied">
				<button type="button" class="bouton" @click="emit('fermer')">Annuler</button>
				<button type="submit" class="bouton bouton-primaire" :disabled="envoi || !pret">
					{{ creation ? 'Créer le ticket' : 'Enregistrer' }}
				</button>
			</div>
		</form>
	</FenetreModale>
</template>

<style scoped>
.grille {
	display: grid;
	grid-template-columns: 1fr 1fr;
	gap: 16px;
}
.pleine {
	grid-column: 1 / -1;
}
.types {
	display: flex;
	flex-wrap: wrap;
	gap: 8px 20px;
	margin: 0;
	padding: 0;
	border: none;
}
.types legend {
	width: 100%;
}
.choix {
	display: inline-flex;
	align-items: center;
	gap: 6px;
	min-height: 40px;
}
.pied {
	justify-content: flex-end;
}
@media (max-width: 640px) {
	.grille {
		grid-template-columns: 1fr;
	}
}
</style>
