<script setup lang="ts">
// Types de ticket (§ 18.6) : libellé, couleur, ordre, désactivation, et
// suppression de ceux qui n'ont jamais servi. Le code n'est plus modifiable :
// les autres applications l'envoient (champ `type` d'un ticket).
import { computed, onMounted, ref } from 'vue'
import * as api from '@/api/administration'
import { erreursValidation, messageErreur } from '@/api/client'
import FenetreModale from '@/components/communs/FenetreModale.vue'
import { useNotificationsStore } from '@/stores/notifications'
import { useReferentielsStore } from '@/stores/referentiels'
import type { DefinitionType } from '@/types/api'

const referentiels = useReferentielsStore()
const notifications = useNotificationsStore()

const nouveau = ref<{
	libelle: string
	code: string
	couleur: string
	codeModifie: boolean
} | null>(null)
const erreurs = ref<Record<string, string[]>>({})

const ordreSuivant = computed(() => Math.max(0, ...referentiels.types.map((t) => t.ordre)) + 1)

onMounted(() => {
	referentiels.charger().catch((e) => notifications.erreur(messageErreur(e)))
})

/** « Nouvelle fonctionnalité » → « nouvelle_fonctionnalite » (format attendu par l'API). */
function codeDepuis(libelle: string): string {
	return libelle
		.normalize('NFD')
		.replace(/[\u0300-\u036f]/g, '')
		.toLowerCase()
		.replace(/[^a-z0-9]+/g, '_')
		.replace(/^_+|_+$/g, '')
		.slice(0, 30)
}

function ouvrirCreation(): void {
	erreurs.value = {}
	nouveau.value = { libelle: '', code: '', couleur: '#6B7280', codeModifie: false }
}

function surLibelle(): void {
	if (nouveau.value && !nouveau.value.codeModifie) {
		nouveau.value.code = codeDepuis(nouveau.value.libelle)
	}
}

async function enregistrer(action: () => Promise<unknown>, succes: string): Promise<boolean> {
	erreurs.value = {}
	try {
		await action()
		notifications.succes(succes)
		return true
	} catch (erreur) {
		erreurs.value = erreursValidation(erreur) ?? {}
		notifications.erreur(messageErreur(erreur))
		return false
	} finally {
		// Badges, filtres et formulaires se mettent à jour partout.
		await referentiels.recharger()
	}
}

async function creer(): Promise<void> {
	const { libelle, code, couleur } = nouveau.value!
	const ok = await enregistrer(
		() => api.creerType({ libelle, code, couleur, ordre: ordreSuivant.value }),
		`Type ${libelle} créé.`,
	)
	if (ok) nouveau.value = null
}

function modifier(type: DefinitionType, donnees: Partial<DefinitionType>): void {
	if (
		donnees.libelle !== undefined &&
		(!donnees.libelle.trim() || donnees.libelle === type.libelle)
	)
		return
	if (
		donnees.ordre !== undefined &&
		(Number.isNaN(donnees.ordre) || donnees.ordre === type.ordre)
	)
		return
	if (donnees.couleur !== undefined && donnees.couleur.toUpperCase() === type.couleur) return
	void enregistrer(() => api.modifierType(type.code, donnees), `Type ${type.libelle} mis à jour.`)
}

function supprimer(type: DefinitionType): void {
	if (
		!window.confirm(
			`Supprimer définitivement le type ${type.libelle} ? ` +
				"Ce n'est possible que si aucun ticket ne l'a jamais eu.",
		)
	)
		return
	void enregistrer(() => api.supprimerType(type.code), `Type ${type.libelle} supprimé.`)
}
</script>

<template>
	<section class="panneau bloc" aria-labelledby="titre-types">
		<div class="entete-bloc">
			<div>
				<h2 id="titre-types">Types de ticket</h2>
				<p class="texte-secondaire">
					Proposés à la création d'un ticket, dans cet ordre. Un type désactivé reste sur
					les tickets qui l'ont déjà.
				</p>
			</div>
			<button type="button" class="bouton bouton-primaire" @click="ouvrirCreation">
				+ Nouveau type
			</button>
		</div>

		<table class="table-simple">
			<thead>
				<tr>
					<th scope="col">Aperçu</th>
					<th scope="col">Libellé</th>
					<th scope="col">Code</th>
					<th scope="col">Couleur</th>
					<th scope="col" class="ordre">Ordre</th>
					<th scope="col">État</th>
					<th scope="col" class="a-droite">Actions</th>
				</tr>
			</thead>
			<tbody>
				<tr v-for="t in referentiels.types" :key="t.code">
					<td>
						<span class="apercu" :style="{ '--couleur': t.couleur }">{{
							t.libelle
						}}</span>
					</td>
					<td>
						<label class="visuellement-cache" :for="`type-libelle-${t.code}`"
							>Libellé du type {{ t.code }}</label
						>
						<input
							:id="`type-libelle-${t.code}`"
							:key="t.libelle"
							class="champ compact"
							:value="t.libelle"
							maxlength="100"
							@change="
								modifier(t, { libelle: ($event.target as HTMLInputElement).value })
							"
						/>
					</td>
					<td>
						<code>{{ t.code }}</code>
					</td>
					<td>
						<label class="visuellement-cache" :for="`type-couleur-${t.code}`"
							>Couleur de {{ t.libelle }}</label
						>
						<input
							:id="`type-couleur-${t.code}`"
							:key="t.couleur"
							class="couleur"
							type="color"
							:value="t.couleur"
							@change="
								modifier(t, { couleur: ($event.target as HTMLInputElement).value })
							"
						/>
					</td>
					<td class="ordre">
						<label class="visuellement-cache" :for="`type-ordre-${t.code}`"
							>Ordre de {{ t.libelle }}</label
						>
						<input
							:id="`type-ordre-${t.code}`"
							:key="t.ordre"
							class="champ compact"
							type="number"
							min="0"
							:value="t.ordre"
							@change="
								modifier(t, {
									ordre: Number(($event.target as HTMLInputElement).value),
								})
							"
						/>
					</td>
					<td>
						<span class="etiquette" :class="{ succes: t.active }">
							{{ t.active ? 'Actif' : 'Désactivé' }}
						</span>
					</td>
					<td class="a-droite">
						<div class="actions fin">
							<button
								type="button"
								class="bouton bouton-petit"
								@click="modifier(t, { active: !t.active })"
							>
								{{ t.active ? 'Désactiver' : 'Réactiver' }}
							</button>
							<button
								type="button"
								class="bouton bouton-petit bouton-danger"
								@click="supprimer(t)"
							>
								Supprimer
							</button>
						</div>
					</td>
				</tr>
				<tr v-if="!referentiels.types.length">
					<td colspan="7" class="texte-secondaire">Aucun type.</td>
				</tr>
			</tbody>
		</table>
	</section>

	<FenetreModale v-if="nouveau" titre="Nouveau type de ticket" @fermer="nouveau = null">
		<form @submit.prevent="creer">
			<label class="libelle" for="nt-libelle">Libellé</label>
			<input
				id="nt-libelle"
				v-model="nouveau.libelle"
				class="champ"
				required
				maxlength="100"
				placeholder="ex. Question"
				@input="surLibelle"
			/>
			<p v-if="erreurs.libelle" class="erreur-champ">{{ erreurs.libelle[0] }}</p>

			<label class="libelle espace" for="nt-code">Code (minuscules, chiffres, _)</label>
			<input
				id="nt-code"
				v-model="nouveau.code"
				class="champ"
				required
				maxlength="30"
				pattern="[a-z0-9_]+"
				spellcheck="false"
				@input="nouveau.codeModifie = true"
			/>
			<p class="texte-secondaire">
				Envoyé par les autres applications ; il ne pourra plus être changé.
			</p>
			<p v-if="erreurs.code" class="erreur-champ">{{ erreurs.code[0] }}</p>

			<label class="libelle espace" for="nt-couleur">Couleur</label>
			<div class="ligne-couleur">
				<input id="nt-couleur" v-model="nouveau.couleur" class="couleur" type="color" />
				<span class="apercu" :style="{ '--couleur': nouveau.couleur }">{{
					nouveau.libelle || 'Aperçu'
				}}</span>
			</div>
			<p v-if="erreurs.couleur" class="erreur-champ">{{ erreurs.couleur[0] }}</p>

			<div class="actions pied">
				<button type="button" class="bouton" @click="nouveau = null">Annuler</button>
				<button type="submit" class="bouton bouton-primaire">Créer le type</button>
			</div>
		</form>
	</FenetreModale>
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
.entete-bloc h2 {
	font-size: 16px;
}
.entete-bloc p {
	margin: 4px 0 0;
}
/* Même rendu que le badge des cartes (BadgeType). */
.apercu {
	display: inline-block;
	padding: 1px 8px;
	border-radius: 999px;
	background: color-mix(in srgb, var(--couleur) 14%, #fff);
	color: color-mix(in srgb, var(--couleur) 72%, #000);
	font-size: 12px;
	font-weight: 600;
	white-space: nowrap;
}
.couleur {
	width: 44px;
	height: 32px;
	padding: 2px;
	border: 1px solid var(--bordure);
	border-radius: var(--rayon-champ);
	background: var(--surface);
	cursor: pointer;
}
.ordre {
	width: 90px;
}
.fin {
	justify-content: flex-end;
}
.espace {
	margin-top: 14px;
}
.ligne-couleur {
	display: flex;
	align-items: center;
	gap: 12px;
}
.pied {
	justify-content: flex-end;
	margin-top: 20px;
}
</style>
