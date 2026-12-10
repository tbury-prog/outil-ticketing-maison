// Routes /admin/* et gestion des référentiels (§ 8.3 et § 12.7). Les secrets
// (mot de passe, jeton, secret de webhook) ne sont renvoyés qu'une fois.
import type {
	Ability,
	Application,
	Categorie,
	DefinitionType,
	EvenementWebhook,
	Jeton,
	Livraison,
	PageSimple,
	Role,
	ServiceApi,
	Utilisateur,
	Webhook,
} from '@/types/api'
import { client } from './client'

/* Comptes de l'équipe */

export async function utilisateurs(): Promise<Utilisateur[]> {
	return (await client.get<{ data: Utilisateur[] }>('/admin/utilisateurs')).data.data
}

export async function creerUtilisateur(donnees: {
	nom: string
	email: string
	role: Role
	initiales?: string
}): Promise<{ utilisateur: Utilisateur; motDePasse: string }> {
	const { data } = await client.post<{ data: Utilisateur; mot_de_passe: string }>(
		'/admin/utilisateurs',
		donnees,
	)
	return { utilisateur: data.data, motDePasse: data.mot_de_passe }
}

export async function modifierUtilisateur(
	id: number,
	donnees: Partial<Pick<Utilisateur, 'nom' | 'initiales' | 'email' | 'role' | 'actif'>>,
): Promise<Utilisateur> {
	return (await client.patch<{ data: Utilisateur }>(`/admin/utilisateurs/${id}`, donnees)).data
		.data
}

export async function reinitialiserMotDePasse(id: number): Promise<string> {
	const { data } = await client.post<{ mot_de_passe: string }>(
		`/admin/utilisateurs/${id}/mot-de-passe`,
	)
	return data.mot_de_passe
}

export async function changerMonMotDePasse(
	actuel: string,
	nouveau: string,
	confirmation: string,
): Promise<void> {
	await client.put('/auth/mot-de-passe', {
		mot_de_passe_actuel: actuel,
		mot_de_passe: nouveau,
		mot_de_passe_confirmation: confirmation,
	})
}

/* Applications et catégories */

export async function creerApplication(donnees: {
	code: string
	nom: string
	prefixe: string
}): Promise<Application> {
	return (await client.post<{ data: Application }>('/applications', donnees)).data.data
}

export async function modifierApplication(
	code: string,
	donnees: Partial<Pick<Application, 'nom' | 'active'>>,
): Promise<Application> {
	return (
		await client.patch<{ data: Application }>(
			`/applications/${encodeURIComponent(code)}`,
			donnees,
		)
	).data.data
}

export async function creerCategorie(donnees: {
	application: string
	nom: string
	parent_id?: number | null
	ordre?: number
}): Promise<Categorie> {
	return (await client.post<{ data: Categorie }>('/categories', donnees)).data.data
}

export async function modifierCategorie(
	id: number,
	donnees: Partial<Pick<Categorie, 'nom' | 'ordre' | 'active'>>,
): Promise<Categorie> {
	return (await client.patch<{ data: Categorie }>(`/categories/${id}`, donnees)).data.data
}

/** Suppression définitive, seulement si l'application n'a jamais servi (sinon 422). */
export async function supprimerApplication(code: string): Promise<void> {
	await client.delete(`/applications/${encodeURIComponent(code)}`)
}

/** Suppression définitive (avec ses sous-catégories), seulement si elle n'a jamais servi. */
export async function supprimerCategorie(id: number): Promise<void> {
	await client.delete(`/categories/${id}`)
}

/* Types de ticket (§ 18.6) */

export async function creerType(donnees: {
	code: string
	libelle: string
	couleur: string
	ordre?: number
}): Promise<DefinitionType> {
	return (await client.post<{ data: DefinitionType }>('/types', donnees)).data.data
}

export async function modifierType(
	code: string,
	donnees: Partial<Pick<DefinitionType, 'libelle' | 'couleur' | 'ordre' | 'active'>>,
): Promise<DefinitionType> {
	return (
		await client.patch<{ data: DefinitionType }>(`/types/${encodeURIComponent(code)}`, donnees)
	).data.data
}

/** Suppression définitive, seulement si le type n'a jamais servi (sinon 422). */
export async function supprimerType(code: string): Promise<void> {
	await client.delete(`/types/${encodeURIComponent(code)}`)
}

/* Services et clés d'API */

export async function services(): Promise<ServiceApi[]> {
	return (await client.get<{ data: ServiceApi[] }>('/admin/services')).data.data
}

export async function creerService(donnees: {
	nom: string
	source: string
	application_defaut: string | null
}): Promise<ServiceApi> {
	return (await client.post<{ data: ServiceApi }>('/admin/services', donnees)).data.data
}

export async function modifierService(
	id: number,
	donnees: Partial<Pick<ServiceApi, 'nom' | 'application_defaut' | 'actif'>>,
): Promise<ServiceApi> {
	return (await client.patch<{ data: ServiceApi }>(`/admin/services/${id}`, donnees)).data.data
}

export async function jetons(service: number): Promise<Jeton[]> {
	return (await client.get<{ data: Jeton[] }>(`/admin/services/${service}/jetons`)).data.data
}

export async function creerJeton(
	service: number,
	nom: string,
	abilities: Ability[],
): Promise<{ jeton: Jeton; enClair: string }> {
	const { data } = await client.post<{ data: Jeton; jeton: string }>(
		`/admin/services/${service}/jetons`,
		{ nom, abilities },
	)
	return { jeton: data.data, enClair: data.jeton }
}

export async function revoquerJeton(service: number, jeton: number): Promise<void> {
	await client.delete(`/admin/services/${service}/jetons/${jeton}`)
}

/* Webhooks */

export interface DonneesWebhook {
	url: string
	evenements: EvenementWebhook[]
	service_id: number | null
	actif: boolean
}

export async function webhooks(): Promise<Webhook[]> {
	return (await client.get<{ data: Webhook[] }>('/admin/webhooks')).data.data
}

export async function creerWebhook(
	donnees: DonneesWebhook,
): Promise<{ webhook: Webhook; secret: string }> {
	const { data } = await client.post<{ data: Webhook; secret: string }>(
		'/admin/webhooks',
		donnees,
	)
	return { webhook: data.data, secret: data.secret }
}

export async function modifierWebhook(
	id: number,
	donnees: Partial<DonneesWebhook>,
): Promise<Webhook> {
	return (await client.patch<{ data: Webhook }>(`/admin/webhooks/${id}`, donnees)).data.data
}

export async function supprimerWebhook(id: number): Promise<void> {
	await client.delete(`/admin/webhooks/${id}`)
}

export async function regenererSecret(id: number): Promise<string> {
	return (await client.post<{ secret: string }>(`/admin/webhooks/${id}/secret`)).data.secret
}

export async function livraisons(webhook: number, page = 1): Promise<PageSimple<Livraison>> {
	return (
		await client.get<PageSimple<Livraison>>(`/admin/webhooks/${webhook}/livraisons`, {
			params: { page, per_page: 20 },
		})
	).data
}

export async function renvoyerLivraison(webhook: number, livraison: number): Promise<Livraison> {
	return (
		await client.post<{ data: Livraison }>(
			`/admin/webhooks/${webhook}/livraisons/${livraison}/renvoyer`,
		)
	).data.data
}
