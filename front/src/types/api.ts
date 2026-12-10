// Types des réponses de l'API Tickets v1 (§ 8). Les noms suivent exactement ceux de l'API.

export type StatutTicket = 'a_trier' | 'a_faire' | 'en_cours' | 'en_test' | 'fait' | 'refuse'
export type StatutPublic = 'recue' | 'prise_en_compte' | 'en_cours' | 'livree' | 'non_retenue'
/** Code d'un type de ticket (GET /types) : « bug », « amelioration »… */
export type TypeTicket = string

/** Type de ticket géré dans l'administration (§ 18.6). */
export interface DefinitionType {
	code: TypeTicket
	libelle: string
	/** #RRGGBB */
	couleur: string
	ordre: number
	active: boolean
}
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

/** Pagination sans total d'estimation (journal des livraisons). */
export interface PageSimple<T> {
	data: T[]
	meta: { page: number; per_page: number; total: number }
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
		par_type: { type: TypeTicket; libelle: string; couleur: string; total: number }[]
	}
	plus_anciens: {
		reference: string
		titre: string
		statut: StatutTicket
		created_at: string
		age_jours: number
	}[]
}

/* ---- Administration (§ 12.7) ---- */

export type Ability = 'tickets:create' | 'tickets:read-own' | 'tickets:read' | 'comments:create'
export type EvenementWebhook = 'ticket.cree' | 'ticket.statut_change' | 'commentaire.public_ajoute'

export interface ServiceApi {
	id: number
	nom: string
	source: string
	application_defaut: string | null
	actif: boolean
	nombre_jetons: number
	created_at: string
}

export interface Jeton {
	id: number
	nom: string
	abilities: Ability[]
	derniere_utilisation: string | null
	created_at: string
}

export interface Livraison {
	id: number
	evenement: EvenementWebhook
	etat: 'livree' | 'en_attente' | 'echec'
	statut_http: number | null
	tentatives: number
	livre_le: string | null
	derniere_erreur: string | null
	payload: unknown
	created_at: string
	updated_at: string
}

export interface Webhook {
	id: number
	service: { id: number; nom: string; source: string } | null
	url: string
	evenements: EvenementWebhook[]
	actif: boolean
	derniere_livraison?: Livraison | null
	created_at: string
}
