// Référentiels pour les filtres et les listes déroulantes, chargés une fois.
import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import * as api from '@/api/referentiels'
import type { Application, Categorie, DefinitionType, Membre } from '@/types/api'

export const useReferentielsStore = defineStore('referentiels', () => {
	const applications = ref<Application[]>([])
	const membres = ref<Membre[]>([])
	/** Types de ticket (§ 18.6), actifs et inactifs. */
	const types = ref<DefinitionType[]>([])
	/** Types proposés pour un nouveau ticket. */
	const typesActifs = computed(() => types.value.filter((t) => t.active))
	const categoriesParApplication = ref<Record<string, Categorie[]>>({})
	let chargement: Promise<void> | null = null

	function charger(): Promise<void> {
		chargement ??= Promise.all([api.applications(), api.membres(), api.types()])
			.then(([apps, liste, listeTypes]) => {
				applications.value = apps
				membres.value = liste
				types.value = listeTypes
			})
			.catch((erreur) => {
				chargement = null
				throw erreur
			})
		return chargement
	}

	async function categories(application: string): Promise<Categorie[]> {
		if (!categoriesParApplication.value[application]) {
			categoriesParApplication.value[application] = await api.categories(application)
		}
		return categoriesParApplication.value[application]
	}

	/** Définition d'un type ; un code inconnu (type supprimé entre-temps) garde son code comme libellé. */
	function type(code: string): DefinitionType {
		return (
			types.value.find((t) => t.code === code) ?? {
				code,
				libelle: code,
				couleur: '#6B7280',
				ordre: 0,
				active: false,
			}
		)
	}

	/** Après une modification dans l'administration : tout sera relu de l'API. */
	async function recharger(): Promise<void> {
		chargement = null
		categoriesParApplication.value = {}
		await charger()
	}

	return {
		applications,
		membres,
		types,
		typesActifs,
		categoriesParApplication,
		charger,
		categories,
		type,
		recharger,
	}
})
