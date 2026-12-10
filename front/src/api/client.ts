// Client HTTP de l'API Tickets. Authentification Sanctum en mode SPA : cookie de
// session + jeton XSRF (comme le CRM). En dev, Vite relaie /api vers Laravel.
import axios, { AxiosError, type AxiosRequestConfig } from 'axios'
import type { ErreursValidation } from '@/types/api'

export const client = axios.create({
	baseURL: '/api/v1',
	withCredentials: true,
	withXSRFToken: true,
	headers: { Accept: 'application/json' },
})

/** Pose le cookie XSRF-TOKEN avant la connexion (et après une session expirée). */
export async function initialiserCsrf(): Promise<void> {
	await axios.get('/sanctum/csrf-cookie', { withCredentials: true })
}

let surDeconnexion: (() => void) | null = null

/** Action à mener quand l'API répond 401 (session expirée) : retour à la connexion. */
export function quandNonAuthentifie(action: () => void): void {
	surDeconnexion = action
}

client.interceptors.response.use(
	(reponse) => reponse,
	async (erreur: AxiosError) => {
		const config = erreur.config as (AxiosRequestConfig & { _reessai?: boolean }) | undefined

		// 419 : jeton CSRF expiré. On en redemande un et on rejoue la requête une fois.
		if (erreur.response?.status === 419 && config && !config._reessai) {
			config._reessai = true
			await initialiserCsrf()
			return client.request(config)
		}

		if (erreur.response?.status === 401 && !config?.url?.startsWith('/auth/')) {
			surDeconnexion?.()
		}

		return Promise.reject(erreur)
	},
)

/** Erreurs de validation (422) par champ, ou null si l'erreur est d'une autre nature. */
export function erreursValidation(erreur: unknown): Record<string, string[]> | null {
	if (erreur instanceof AxiosError && erreur.response?.status === 422) {
		return (erreur.response.data as ErreursValidation).errors ?? {}
	}
	return null
}

/** Message lisible pour une notification. */
export function messageErreur(erreur: unknown): string {
	if (erreur instanceof AxiosError) {
		const statut = erreur.response?.status
		const erreurs = erreursValidation(erreur)
		if (erreurs) {
			const premier = Object.values(erreurs)[0]?.[0]
			return premier ?? 'Données invalides.'
		}
		if (statut === 403) return "Vous n'avez pas le droit de faire cette action."
		if (statut === 404) return 'Ticket introuvable.'
		if (statut === 429) return 'Trop de requêtes : réessayez dans une minute.'
		if (!erreur.response) return "L'API ne répond pas. Vérifiez votre connexion."
		const message = (erreur.response.data as { message?: string } | undefined)?.message
		if (message) return message
	}
	return 'Une erreur inattendue est survenue.'
}
