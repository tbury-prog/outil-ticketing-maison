// Données de test : un ticket complet, surchargeable champ par champ.
import type { DefinitionType, LigneHistorique, Ticket } from '@/types/api'

let compteur = 0

export function unTicket(valeurs: Partial<Ticket> = {}): Ticket {
	compteur++
	return {
		reference: `CRM-${compteur}`,
		titre: `Ticket ${compteur}`,
		description: null,
		type: 'bug',
		priorite: 'normale',
		estimation_heures: null,
		statut: 'a_faire',
		statut_public: 'prise_en_compte',
		position: 0,
		application: { code: 'CRM', nom: 'CRM' },
		categorie: null,
		assigne: null,
		createur_type: 'utilisateur',
		source: null,
		demandeur: { id: null, nom: null, email: null },
		termine_le: null,
		created_at: '2026-12-01T09:00:00Z',
		updated_at: '2026-12-01T09:00:00Z',
		...valeurs,
	}
}

export function uneLigne(valeurs: Partial<LigneHistorique>): LigneHistorique {
	return {
		action: 'modification',
		champ: null,
		ancienne_valeur: null,
		nouvelle_valeur: null,
		auteur: { type: 'utilisateur', nom: 'Tom Bury' },
		created_at: '2026-12-01T09:00:00Z',
		...valeurs,
	}
}

/** Les 3 types de départ, comme les renvoie GET /types. */
export const TYPES_DE_DEPART: DefinitionType[] = [
	{ code: 'bug', libelle: 'Bug', couleur: '#DC2626', ordre: 1, active: true },
	{ code: 'amelioration', libelle: 'Amélioration', couleur: '#2563EB', ordre: 2, active: true },
	{
		code: 'nouveaute',
		libelle: 'Nouvelle fonctionnalité',
		couleur: '#059669',
		ordre: 3,
		active: true,
	},
]
