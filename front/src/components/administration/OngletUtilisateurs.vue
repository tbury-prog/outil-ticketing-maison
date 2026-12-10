<script setup lang="ts">
// Comptes de l'équipe : création (mot de passe généré, affiché une fois), rôle,
// réinitialisation du mot de passe, désactivation et réactivation.
import { onMounted, ref } from 'vue'
import * as api from '@/api/administration'
import { erreursValidation, messageErreur } from '@/api/client'
import FenetreSecret from '@/components/administration/FenetreSecret.vue'
import FenetreModale from '@/components/communs/FenetreModale.vue'
import { mettreAJour } from '@/domaine/listes'
import { useNotificationsStore } from '@/stores/notifications'
import { useSessionStore } from '@/stores/session'
import type { Role, Utilisateur } from '@/types/api'

const ROLES: { code: Role; libelle: string }[] = [
	{ code: 'admin', libelle: 'Admin' },
	{ code: 'membre', libelle: 'Membre' },
	{ code: 'lecteur', libelle: 'Lecteur (lecture seule)' },
]

const notifications = useNotificationsStore()
const session = useSessionStore()

const comptes = ref<Utilisateur[]>([])
const creation = ref(false)
const formulaire = ref({ nom: '', email: '', role: 'membre' as Role })
const erreurs = ref<Record<string, string[]>>({})
const secret = ref<{ titre: string; valeur: string } | null>(null)

async function charger(): Promise<void> {
	try {
		comptes.value = await api.utilisateurs()
	} catch (erreur) {
		notifications.erreur(messageErreur(erreur))
	}
}

onMounted(charger)

async function creer(): Promise<void> {
	erreurs.value = {}
	try {
		const { utilisateur, motDePasse } = await api.creerUtilisateur(formulaire.value)
		creation.value = false
		formulaire.value = { nom: '', email: '', role: 'membre' }
		secret.value = { titre: `Compte de ${utilisateur.nom} créé`, valeur: motDePasse }
		await charger()
	} catch (erreur) {
		erreurs.value = erreursValidation(erreur) ?? {}
		if (!Object.keys(erreurs.value).length) notifications.erreur(messageErreur(erreur))
	}
}

async function modifier(compte: Utilisateur, donnees: Partial<Utilisateur>): Promise<void> {
	try {
		const misAJour = await api.modifierUtilisateur(compte.id, donnees)
		mettreAJour(comptes.value, misAJour)
		notifications.succes(`Compte de ${compte.nom} mis à jour.`)
	} catch (erreur) {
		notifications.erreur(messageErreur(erreur))
		await charger() // remet le menu Rôle à sa vraie valeur
	}
}

async function reinitialiser(compte: Utilisateur): Promise<void> {
	if (
		!window.confirm(
			`Générer un nouveau mot de passe pour ${compte.nom} ? L'ancien ne fonctionnera plus.`,
		)
	)
		return
	try {
		secret.value = {
			titre: `Nouveau mot de passe de ${compte.nom}`,
			valeur: await api.reinitialiserMotDePasse(compte.id),
		}
	} catch (erreur) {
		notifications.erreur(messageErreur(erreur))
	}
}
</script>

<template>
	<section class="panneau bloc" aria-labelledby="titre-comptes">
		<div class="entete-bloc">
			<h2 id="titre-comptes">Comptes de l'équipe</h2>
			<button type="button" class="bouton bouton-primaire" @click="creation = true">
				+ Nouveau compte
			</button>
		</div>
		<table class="table-simple">
			<thead>
				<tr>
					<th scope="col">Nom</th>
					<th scope="col">E-mail</th>
					<th scope="col">Rôle</th>
					<th scope="col">État</th>
					<th scope="col" class="a-droite">Actions</th>
				</tr>
			</thead>
			<tbody>
				<tr v-for="c in comptes" :key="c.id">
					<td>{{ c.nom }}</td>
					<td>{{ c.email }}</td>
					<td>
						<label class="visuellement-cache" :for="`role-${c.id}`"
							>Rôle de {{ c.nom }}</label
						>
						<select
							:id="`role-${c.id}`"
							class="champ compact"
							:value="c.role"
							:disabled="c.id === session.utilisateur?.id"
							@change="
								modifier(c, {
									role: ($event.target as HTMLSelectElement).value as Role,
								})
							"
						>
							<option v-for="r in ROLES" :key="r.code" :value="r.code">
								{{ r.libelle }}
							</option>
						</select>
					</td>
					<td>
						<span class="etiquette" :class="{ succes: c.actif }">
							{{ c.actif ? 'Actif' : 'Désactivé' }}
						</span>
					</td>
					<td class="a-droite">
						<span v-if="c.id === session.utilisateur?.id" class="texte-secondaire"
							>Vous</span
						>
						<div v-else class="actions fin">
							<button
								type="button"
								class="bouton bouton-petit"
								@click="reinitialiser(c)"
							>
								Nouveau mot de passe
							</button>
							<button
								type="button"
								class="bouton bouton-petit"
								:class="{ 'bouton-danger': c.actif }"
								@click="modifier(c, { actif: !c.actif })"
							>
								{{ c.actif ? 'Désactiver' : 'Réactiver' }}
							</button>
						</div>
					</td>
				</tr>
			</tbody>
		</table>
	</section>

	<FenetreModale v-if="creation" titre="Nouveau compte" @fermer="creation = false">
		<form @submit.prevent="creer">
			<label class="libelle" for="u-nom">Nom</label>
			<input id="u-nom" v-model="formulaire.nom" class="champ" required maxlength="100" />
			<p v-if="erreurs.nom" class="erreur-champ">{{ erreurs.nom[0] }}</p>

			<label class="libelle espace" for="u-email">E-mail</label>
			<input id="u-email" v-model="formulaire.email" class="champ" type="email" required />
			<p v-if="erreurs.email" class="erreur-champ">{{ erreurs.email[0] }}</p>

			<label class="libelle espace" for="u-role">Rôle</label>
			<select id="u-role" v-model="formulaire.role" class="champ">
				<option v-for="r in ROLES" :key="r.code" :value="r.code">{{ r.libelle }}</option>
			</select>

			<p class="texte-secondaire espace">
				Un mot de passe sera généré et affiché une seule fois, à transmettre à la personne.
			</p>
			<div class="actions pied">
				<button type="button" class="bouton" @click="creation = false">Annuler</button>
				<button type="submit" class="bouton bouton-primaire">Créer le compte</button>
			</div>
		</form>
	</FenetreModale>

	<FenetreSecret
		v-if="secret"
		:titre="secret.titre"
		libelle="Mot de passe"
		:valeur="secret.valeur"
		consigne="Transmettez-le à la personne : elle pourra le changer depuis « Mon mot de passe »."
		@fermer="secret = null"
	/>
</template>

<style scoped>
.bloc {
	padding: 20px 22px;
}
.entete-bloc {
	display: flex;
	align-items: center;
	justify-content: space-between;
	margin-bottom: 12px;
}
.entete-bloc h2 {
	font-size: 16px;
}
.compact {
	width: auto;
	min-height: 32px;
	padding: 2px 8px;
}
.fin {
	justify-content: flex-end;
}
.espace {
	margin-top: 14px;
}
.pied {
	justify-content: flex-end;
	margin-top: 20px;
}
</style>
