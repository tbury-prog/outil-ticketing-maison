// Référentiels pour les filtres et les listes déroulantes, chargés une fois.
import { defineStore } from 'pinia'
import { ref } from 'vue'
import * as api from '@/api/referentiels'
import type { Application, Categorie, Membre } from '@/types/api'

export const useReferentielsStore = defineStore('referentiels', () => {
	const applications = ref<Application[]>([])
	const membres = ref<Membre[]>([])
	const categoriesParApplication = ref<Record<string, Categorie[]>>({})
	let chargement: Promise<void> | null = null

	function charger(): Promise<void> {
		chargement ??= Promise.all([api.applications(), api.membres()])
			.then(([apps, liste]) => {
				applications.value = apps
				membres.value = liste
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

	/** Après une modification dans l'administration : tout sera relu de l'API. */
	async function recharger(): Promise<void> {
		chargement = null
		categoriesParApplication.value = {}
		await charger()
	}

	return { applications, membres, categoriesParApplication, charger, categories, recharger }
})
