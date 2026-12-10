// Utilisateur connecté et droits d'interface (le backend revérifie toujours).
import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import * as apiAuth from '@/api/auth'
import type { Utilisateur } from '@/types/api'

export const useSessionStore = defineStore('session', () => {
	const utilisateur = ref<Utilisateur | null>(null)
	const verifiee = ref(false)

	const connecte = computed(() => utilisateur.value !== null)
	/** Le lecteur voit tout en lecture seule (§ 12.3). */
	const peutModifier = computed(() => !!utilisateur.value && utilisateur.value.role !== 'lecteur')
	const estAdmin = computed(() => utilisateur.value?.role === 'admin')

	/** Vérifie une fois la session existante (cookie) au démarrage. */
	async function verifier(): Promise<void> {
		if (verifiee.value) return
		try {
			utilisateur.value = await apiAuth.moi()
		} catch {
			utilisateur.value = null
		} finally {
			verifiee.value = true
		}
	}

	async function connecter(email: string, password: string): Promise<void> {
		utilisateur.value = await apiAuth.connexion(email, password)
		verifiee.value = true
	}

	async function deconnecter(): Promise<void> {
		try {
			await apiAuth.deconnexion()
		} finally {
			oublier()
		}
	}

	/** Session expirée côté serveur. */
	function oublier(): void {
		utilisateur.value = null
	}

	return {
		utilisateur,
		verifiee,
		connecte,
		peutModifier,
		estAdmin,
		verifier,
		connecter,
		deconnecter,
		oublier,
	}
})
