import type {
	Commentaire,
	LigneHistorique,
	Page,
	PrioriteTicket,
	StatutTicket,
	Ticket,
	TypeTicket,
	Visibilite,
} from '@/types/api'
import { isAxiosError } from 'axios'
import { client } from './client'

/** Filtres, tri et pagination de GET /tickets (§ 8.3). */
export interface ParametresListe {
	application?: string[]
	statut?: StatutTicket[]
	type?: TypeTicket[]
	priorite?: PrioriteTicket[]
	assigne?: number | 'aucun'
	categorie?: number
	q?: string
	ouverts?: 1
	termine_depuis?: string
	sort?: string
	page?: number
	per_page?: number
}

/** Champs d'un ticket à la création ou à la modification. */
export interface DonneesTicket {
	application?: string
	titre?: string
	description?: string | null
	type?: TypeTicket
	priorite?: PrioriteTicket
	statut?: StatutTicket
	estimation_heures?: number | null
	categorie_id?: number | null
	assigne_id?: number | null
	demandeur?: { nom?: string | null; email?: string | null }
	commentaire_refus?: string
}

/** Retire les filtres vides pour garder des URL d'API lisibles. */
function nettoyer(parametres: ParametresListe): Record<string, unknown> {
	return Object.fromEntries(
		Object.entries(parametres).filter(
			([, v]) => v !== undefined && v !== '' && !(Array.isArray(v) && v.length === 0),
		),
	)
}

/** Colonnes de l'export Excel (§ 11) ; la référence et le titre sont toujours exportés. */
export type ColonneExport =
	| 'application'
	| 'categorie'
	| 'sous_categorie'
	| 'type'
	| 'priorite'
	| 'estimation'
	| 'statut'
	| 'assigne'
	| 'demandeur'
	| 'source'
	| 'creation'
	| 'mise_a_jour'
	| 'termine_le'
	| 'description'

/**
 * GET /export.xlsx : mêmes filtres et même tri que la liste, sans pagination.
 * Renvoie le fichier et le nom proposé par l'API (tickets_AAAA-MM-JJ.xlsx).
 */
export async function exporter(
	parametres: ParametresListe,
	colonnes: ColonneExport[],
): Promise<{ fichier: Blob; nom: string }> {
	const { page: _page, per_page: _parPage, ...filtres } = parametres
	try {
		const reponse = await client.get<Blob>('/export.xlsx', {
			params: { ...nettoyer(filtres), colonnes: colonnes.join(',') },
			responseType: 'blob',
		})
		const disposition = String(reponse.headers['content-disposition'] ?? '')
		const nom = /filename="?([^";]+)"?/.exec(disposition)?.[1] ?? 'tickets.xlsx'
		return { fichier: reponse.data, nom }
	} catch (erreur) {
		// En cas d'erreur, la réponse JSON arrive elle aussi sous forme de Blob.
		if (isAxiosError(erreur) && erreur.response?.data instanceof Blob) {
			try {
				erreur.response.data = JSON.parse(await erreur.response.data.text())
			} catch {
				// Réponse illisible : on garde l'erreur d'origine.
			}
		}
		throw erreur
	}
}

export async function lister(parametres: ParametresListe): Promise<Page<Ticket>> {
	const { data } = await client.get<Page<Ticket>>('/tickets', { params: nettoyer(parametres) })
	return data
}

export async function lire(reference: string): Promise<Ticket> {
	const { data } = await client.get<{ data: Ticket }>(`/tickets/${encodeURIComponent(reference)}`)
	return data.data
}

export async function creer(donnees: DonneesTicket): Promise<Ticket> {
	const { data } = await client.post<{ data: Ticket }>('/tickets', donnees)
	return data.data
}

export async function modifier(reference: string, donnees: DonneesTicket): Promise<Ticket> {
	const { data } = await client.patch<{ data: Ticket }>(
		`/tickets/${encodeURIComponent(reference)}`,
		donnees,
	)
	return data.data
}

/** Déplacement dans le Kanban (§ 18.2, point 5, pour le sens de « position »). */
export async function deplacer(
	reference: string,
	statut: StatutTicket,
	position: number,
	commentaireRefus?: string,
): Promise<Ticket> {
	const { data } = await client.patch<{ data: Ticket }>(
		`/tickets/${encodeURIComponent(reference)}/position`,
		{ statut, position, commentaire_refus: commentaireRefus },
	)
	return data.data
}

export async function supprimer(reference: string): Promise<void> {
	await client.delete(`/tickets/${encodeURIComponent(reference)}`)
}

export async function commentaires(reference: string): Promise<Commentaire[]> {
	const { data } = await client.get<{ data: Commentaire[] }>(
		`/tickets/${encodeURIComponent(reference)}/commentaires`,
	)
	return data.data
}

export async function commenter(
	reference: string,
	texte: string,
	visibilite: Visibilite,
): Promise<Commentaire> {
	const { data } = await client.post<{ data: Commentaire }>(
		`/tickets/${encodeURIComponent(reference)}/commentaires`,
		{ texte, visibilite },
	)
	return data.data
}

export async function supprimerCommentaire(reference: string, id: number): Promise<void> {
	await client.delete(`/tickets/${encodeURIComponent(reference)}/commentaires/${id}`)
}

export async function historique(reference: string): Promise<LigneHistorique[]> {
	const { data } = await client.get<{ data: LigneHistorique[] }>(
		`/tickets/${encodeURIComponent(reference)}/historique`,
	)
	return data.data
}
