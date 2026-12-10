// Types des réponses de l'API Tickets v1 (§ 8). Les noms suivent exactement ceux de l'API.

export type StatutTicket = 'a_trier' | 'a_faire' | 'en_cours' | 'en_test' | 'fait' | 'refuse'
export type StatutPublic = 'recue' | 'prise_en_compte' | 'en_cours' | 'livree' | 'non_retenue'
export type TypeTicket = 'bug' | 'amelioration' | 'nouveaute'
export type PrioriteTicket = 'basse' | 'normale' | 'haute'
export type Role = 'admin' | 'membre' | 'lecteur'
export type Visibilite = 'interne' | 'publique'
export type TypeActeur = 'utilisateur' | 'service'

export interface Utilisateur {
	id: number
	nom: string
	initiales: string
	email: string
	role: Role
	actif: boolean
}

export interface Membre {
	id: number
	nom: string
	initiales: string
}

export interface Application {
	code: string
	nom: string
	prefixe: string
	active: boolean
}

export interface Categorie {
	id: number
	nom: string
	parent_id: number | null
	ordre: number
	active: boolean
	sous_categories?: Categorie[]
}

export interface Ticket {
	reference: string
	titre: string
	description: string | null
	type: TypeTicket
	priorite: PrioriteTicket
	estimation_heures: number | null
	statut: StatutTicket
	statut_public: StatutPublic
	position: number
	application: { code: string; nom: string }
	categorie: { id: number; nom: string; parent: { id: number; nom: string } | null } | null
	assigne: Membre | null
	createur_type: TypeActeur
	source: string | null
	demandeur: { id: string | null; nom: string | null; email: string | null }
	termine_le: string | null
	created_at: string
	updated_at: string
}

export interface Commentaire {
	id: number
	auteur: { type: TypeActeur; nom: string }
	texte: string
	visibilite: Visibilite
	created_at: string
}

export interface LigneHistorique {
	action: string
	champ: string | null
	ancienne_valeur: string | null
	nouvelle_valeur: string | null
	auteur: { type: TypeActeur; nom: string }
	created_at: string
}

export interface MetaPagination {
	page: number
	per_page: number
	total: number
	estimation_heures: number
}

export interface Page<T> {
	data: T[]
	meta: MetaPagination
}

/** Erreur 422 de l'API (§ 8.1). */
export interface ErreursValidation {
	message: string
	errors: Record<string, string[]>
}

/** GET /stats (§ 10). */
export interface Statistiques {
	periode: { du: string; au: string }
	application: string | null
	ouverts: { total: number; a_trier: number }
	termines_ce_mois: { total: number; mois_precedent: number }
	/** Jours, 1 décimale ; null si aucun ticket fait sur la période. */
	delai_moyen_jours: number | null
	temps_restant: { heures: number; non_estimes: number }
	/** Mois « AAAA-MM ». */
	par_mois: { mois: string; crees: number; termines: number }[]
	repartition: {
		par_application: { code: string; nom: string; total: number }[]
		par_type: { type: TypeTicket; total: number }[]
	}
	plus_anciens: {
		reference: string
		titre: string
		statut: StatutTicket
		created_at: string
		age_jours: number
	}[]
}
