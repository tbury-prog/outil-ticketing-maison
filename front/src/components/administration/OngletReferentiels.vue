<script setup lang="ts">
// Applications et catégories (§ 12.7) : création, nom, ordre et désactivation.
// Le code et le préfixe d'une application ne sont plus modifiables ensuite.
// Suppression définitive seulement de ce qui n'a jamais servi (§ 18.6).
import { computed, onMounted, ref, watch } from 'vue'
import * as api from '@/api/administration'
import { erreursValidation, messageErreur } from '@/api/client'
import FenetreModale from '@/components/communs/FenetreModale.vue'
import { useNotificationsStore } from '@/stores/notifications'
import { useReferentielsStore } from '@/stores/referentiels'
import type { Categorie } from '@/types/api'

const referentiels = useReferentielsStore()
const notifications = useNotificationsStore()

const selection = ref<string | null>(null)
const categories = ref<Categorie[]>([])
const nouvelleApplication = ref<{ code: string; nom: string; prefixe: string } | null>(null)
const nouvelleCategorie = ref<{ nom: string; parent: Categorie | null } | null>(null)
const erreurs = ref<Record<string, string[]>>({})

const applicationChoisie = computed(() =>
	referentiels.applications.find((a) => a.code === selection.value),
)

async function chargerCategories(): Promise<void> {
	if (!selection.value) return
	try {
		categories.value = await referentiels.categories(selection.value)
	} catch (erreur) {
		notifications.erreur(messageErreur(erreur))
	}
}

onMounted(async () => {
	try {
		await referentiels.charger()
		selection.value = referentiels.applications[0]?.code ?? null
	} catch (erreur) {
		notifications.erreur(messageErreur(erreur))
	}
})
watch(selection, chargerCategories)

async function rafraichir(): Promise<void> {
	await referentiels.recharger()
	await chargerCategories()
}

async function enregistrer(action: () => Promise<unknown>, succes: string): Promise<boolean> {
	erreurs.value = {}
	try {
		await action()
		notifications.succes(succes)
		await rafraichir()
		return true
	} catch (erreur) {
		erreurs.value = erreursValidation(erreur) ?? {}
		notifications.erreur(messageErreur(erreur))
		await rafraichir()
		return false
	}
}

async function supprimerApplication(): Promise<void> {
	const application = applicationChoisie.value
	if (
		!application ||
		!window.confirm(
			`Supprimer définitivement l'application ${application.nom} et ses catégories ? ` +
				"Ce n'est possible que si aucun ticket ne l'utilise.",
		)
	)
		return
	const ok = await enregistrer(
		() => api.supprimerApplication(application.code),
		`Application ${application.nom} supprimée.`,
	)
	if (ok) selection.value = referentiels.applications[0]?.code ?? null
}

function supprimerCategorie(categorie: Categorie): void {
	const sous = categorie.sous_categories?.length ? ' et ses sous-catégories' : ''
	if (
		!window.confirm(
			`Supprimer définitivement la catégorie ${categorie.nom}${sous} ? ` +
				"Ce n'est possible que si aucun ticket ne l'utilise.",
		)
	)
		return
	void enregistrer(
		() => api.supprimerCategorie(categorie.id),
		`Catégorie ${categorie.nom} supprimée.`,
	)
}

async function creerApplication(): Promise<void> {
	const donnees = nouvelleApplication.value!
	const ok = await enregistrer(
		() =>
			api.creerApplication({
				...donnees,
				code: donnees.code.toUpperCase(),
				prefixe: donnees.prefixe.toUpperCase(),
			}),
		`Application ${donnees.nom} créée.`,
	)
	if (ok) {
		nouvelleApplication.value = null
		selection.value = donnees.code.toUpperCase()
	}
}

async function creerCategorie(): Promise<void> {
	const { nom, parent } = nouvelleCategorie.value!
	const ok = await enregistrer(
		() =>
			api.creerCategorie({
				application: selection.value!,
				nom,
				parent_id: parent?.id ?? null,
			}),
		`Catégorie ${nom} créée.`,
	)
	if (ok) nouvelleCategorie.value = null
}

function renommerApplication(nom: string): void {
	const application = applicationChoisie.value
	if (!application || !nom.trim() || nom === application.nom) return
	void enregistrer(
		() => api.modifierApplication(application.code, { nom: nom.trim() }),
		'Application renommée.',
	)
}

function modifierCategorie(categorie: Categorie, donnees: Partial<Categorie>): void {
	if (donnees.nom !== undefined && (!donnees.nom.trim() || donnees.nom === categorie.nom)) return
	if (
		donnees.ordre !== undefined &&
		(Number.isNaN(donnees.ordre) || donnees.ordre === categorie.ordre)
	)
		return
	void enregistrer(
		() => api.modifierCategorie(categorie.id, donnees),
		`Catégorie ${categorie.nom} mise à jour.`,
	)
}
</script>

<template>
	<div class="disposition">
		<section class="panneau bloc" aria-labelledby="titre-applications">
			<div class="entete-bloc">
				<h2 id="titre-applications">Applications</h2>
				<button
					type="button"
					class="bouton bouton-petit"
					@click="nouvelleApplication = { code: '', nom: '', prefixe: '' }"
				>
					+ Ajouter
				</button>
			</div>
			<ul class="liste-applications">
				<li v-for="a in referentiels.applications" :key="a.code">
					<button
						type="button"
						class="choix-application"
						:aria-pressed="selection === a.code"
						@click="selection = a.code"
					>
						<span>{{ a.nom }}</span>
						<span class="texte-secondaire">{{ a.code }} · {{ a.prefixe }}-</span>
						<span v-if="!a.active" class="etiquette">Désactivée</span>
					</button>
				</li>
			</ul>
		</section>

		<section v-if="applicationChoisie" class="panneau bloc" aria-labelledby="titre-application">
			<div class="entete-bloc">
				<h2 id="titre-application">{{ applicationChoisie.nom }}</h2>
				<div class="actions">
					<button
						type="button"
						class="bouton bouton-petit"
						:class="{ 'bouton-danger': applicationChoisie.active }"
						@click="
							enregistrer(
								() =>
									api.modifierApplication(applicationChoisie!.code, {
										active: !applicationChoisie!.active,
									}),
								applicationChoisie!.active
									? 'Application désactivée.'
									: 'Application réactivée.',
							)
						"
					>
						{{
							applicationChoisie.active
								? "Désactiver l'application"
								: "Réactiver l'application"
						}}
					</button>
					<button
						type="button"
						class="bouton bouton-petit bouton-danger"
						@click="supprimerApplication"
					>
						Supprimer
					</button>
				</div>
			</div>
			<div class="champ-ligne">
				<label class="libelle" for="app-nom">Nom</label>
				<input
					id="app-nom"
					:key="applicationChoisie.code + applicationChoisie.nom"
					class="champ"
					:value="applicationChoisie.nom"
					maxlength="100"
					@change="renommerApplication(($event.target as HTMLInputElement).value)"
				/>
				<p class="texte-secondaire">
					Code {{ applicationChoisie.code }} et préfixe {{ applicationChoisie.prefixe }} :
					non modifiables (ils figurent dans les références des tickets).
				</p>
			</div>

			<div class="entete-bloc espace">
				<h3>Catégories</h3>
				<button
					type="button"
					class="bouton bouton-petit"
					@click="nouvelleCategorie = { nom: '', parent: null }"
				>
					+ Catégorie
				</button>
			</div>
			<table class="table-simple">
				<thead>
					<tr>
						<th scope="col">Nom</th>
						<th scope="col" class="ordre">Ordre</th>
						<th scope="col">État</th>
						<th scope="col" class="a-droite">Actions</th>
					</tr>
				</thead>
				<tbody>
					<template v-for="c in categories" :key="c.id">
						<tr
							v-for="ligne in [c, ...(c.sous_categories ?? [])]"
							:key="ligne.id"
							:class="{ enfant: ligne.parent_id }"
						>
							<td>
								<label class="visuellement-cache" :for="`cat-${ligne.id}`"
									>Nom de la catégorie</label
								>
								<input
									:id="`cat-${ligne.id}`"
									:key="ligne.nom"
									class="champ compact"
									:value="ligne.nom"
									maxlength="100"
									@change="
										modifierCategorie(ligne, {
											nom: ($event.target as HTMLInputElement).value,
										})
									"
								/>
							</td>
							<td class="ordre">
								<label class="visuellement-cache" :for="`ordre-${ligne.id}`"
									>Ordre de {{ ligne.nom }}</label
								>
								<input
									:id="`ordre-${ligne.id}`"
									:key="ligne.ordre"
									class="champ compact"
									type="number"
									min="0"
									:value="ligne.ordre"
									@change="
										modifierCategorie(ligne, {
											ordre: Number(
												($event.target as HTMLInputElement).value,
											),
										})
									"
								/>
							</td>
							<td>
								<span class="etiquette" :class="{ succes: ligne.active }">
									{{ ligne.active ? 'Active' : 'Désactivée' }}
								</span>
							</td>
							<td class="a-droite">
								<div class="actions fin">
									<button
										v-if="!ligne.parent_id"
										type="button"
										class="bouton bouton-petit"
										@click="nouvelleCategorie = { nom: '', parent: ligne }"
									>
										+ Sous-catégorie
									</button>
									<button
										type="button"
										class="bouton bouton-petit"
										@click="modifierCategorie(ligne, { active: !ligne.active })"
									>
										{{ ligne.active ? 'Désactiver' : 'Réactiver' }}
									</button>
									<button
										type="button"
										class="bouton bouton-petit bouton-danger"
										@click="supprimerCategorie(ligne)"
									>
										Supprimer
									</button>
								</div>
							</td>
						</tr>
					</template>
					<tr v-if="!categories.length">
						<td colspan="4" class="texte-secondaire">Aucune catégorie.</td>
					</tr>
				</tbody>
			</table>
		</section>
	</div>

	<FenetreModale
		v-if="nouvelleApplication"
		titre="Nouvelle application"
		@fermer="nouvelleApplication = null"
	>
		<form @submit.prevent="creerApplication">
			<label class="libelle" for="na-nom">Nom</label>
			<input
				id="na-nom"
				v-model="nouvelleApplication.nom"
				class="champ"
				required
				maxlength="100"
			/>
			<p v-if="erreurs.nom" class="erreur-champ">{{ erreurs.nom[0] }}</p>
			<label class="libelle espace" for="na-code">Code (majuscules, chiffres, _)</label>
			<input
				id="na-code"
				v-model="nouvelleApplication.code"
				class="champ"
				required
				maxlength="20"
			/>
			<p v-if="erreurs.code" class="erreur-champ">{{ erreurs.code[0] }}</p>
			<label class="libelle espace" for="na-prefixe"
				>Préfixe des références (ex. CRM → CRM-42)</label
			>
			<input
				id="na-prefixe"
				v-model="nouvelleApplication.prefixe"
				class="champ"
				required
				maxlength="10"
			/>
			<p v-if="erreurs.prefixe" class="erreur-champ">{{ erreurs.prefixe[0] }}</p>
			<p class="texte-secondaire espace">
				Le code et le préfixe ne pourront plus être modifiés.
			</p>
			<div class="actions pied">
				<button type="button" class="bouton" @click="nouvelleApplication = null">
					Annuler
				</button>
				<button type="submit" class="bouton bouton-primaire">Créer l'application</button>
			</div>
		</form>
	</FenetreModale>

	<FenetreModale
		v-if="nouvelleCategorie"
		:titre="
			nouvelleCategorie.parent
				? `Nouvelle sous-catégorie de ${nouvelleCategorie.parent.nom}`
				: 'Nouvelle catégorie'
		"
		@fermer="nouvelleCategorie = null"
	>
		<form @submit.prevent="creerCategorie">
			<label class="libelle" for="nc-nom">Nom</label>
			<input
				id="nc-nom"
				v-model="nouvelleCategorie.nom"
				class="champ"
				required
				maxlength="100"
			/>
			<p v-if="erreurs.nom" class="erreur-champ">{{ erreurs.nom[0] }}</p>
			<div class="actions pied">
				<button type="button" class="bouton" @click="nouvelleCategorie = null">
					Annuler
				</button>
				<button type="submit" class="bouton bouton-primaire">Créer</button>
			</div>
		</form>
	</FenetreModale>
</template>

<style scoped>
.disposition {
	display: grid;
	grid-template-columns: 280px minmax(0, 1fr);
	gap: 16px;
	align-items: start;
}
.bloc {
	padding: 20px 22px;
}
.entete-bloc {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 12px;
	margin-bottom: 12px;
}
.entete-bloc h2,
.entete-bloc h3 {
	font-size: 16px;
}
.espace {
	margin-top: 20px;
}
.liste-applications {
	display: flex;
	flex-direction: column;
	gap: 4px;
	margin: 0;
	padding: 0;
	list-style: none;
}
.choix-application {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 4px 8px;
	width: 100%;
	min-height: 40px;
	padding: 8px 10px;
	border: none;
	border-radius: var(--rayon-champ);
	background: transparent;
	color: var(--texte);
	font: inherit;
	text-align: left;
	cursor: pointer;
}
.choix-application:hover {
	background: #f3f4f6;
}
.choix-application[aria-pressed='true'] {
	background: var(--primaire-fond);
	color: var(--primaire-fonce);
	font-weight: 600;
}
.champ-ligne .texte-secondaire {
	margin: 6px 0 0;
}
.compact {
	min-height: 32px;
	padding: 2px 8px;
}
.ordre {
	width: 90px;
}
.enfant td:first-child {
	padding-left: 36px;
}
.fin {
	justify-content: flex-end;
}
.pied {
	justify-content: flex-end;
	margin-top: 20px;
}
@media (width < 1000px) {
	.disposition {
		grid-template-columns: minmax(0, 1fr);
	}
}
</style>
