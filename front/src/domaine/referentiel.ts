// Libellés, couleurs et ordres issus du cahier des charges (§ 6 et § 12.0).
import type { PrioriteTicket, StatutTicket, TypeTicket } from '@/types/api'

export interface DefinitionStatut {
	code: StatutTicket
	libelle: string
	couleur: string
	ferme: boolean
}

/** Statuts internes, dans l'ordre du Kanban (§ 6.1). */
export const STATUTS: readonly DefinitionStatut[] = [
	{ code: 'a_trier', libelle: 'À trier', couleur: '#6B7280', ferme: false },
	{ code: 'a_faire', libelle: 'À faire', couleur: '#2563EB', ferme: false },
	{ code: 'en_cours', libelle: 'En cours', couleur: '#D97706', ferme: false },
	{ code: 'en_test', libelle: 'En test', couleur: '#7C3AED', ferme: false },
	{ code: 'fait', libelle: 'Fait', couleur: '#059669', ferme: true },
	{ code: 'refuse', libelle: 'Refusé', couleur: '#DC2626', ferme: true },
]

export const STATUTS_OUVERTS: StatutTicket[] = STATUTS.filter((s) => !s.ferme).map((s) => s.code)

export function statut(code: StatutTicket): DefinitionStatut {
	const definition = STATUTS.find((s) => s.code === code)
	if (!definition) throw new Error(`Statut inconnu : ${code}`)
	return definition
}

export const TYPES: readonly { code: TypeTicket; libelle: string; court: string }[] = [
	{ code: 'bug', libelle: 'Bug', court: 'Bug' },
	{ code: 'amelioration', libelle: 'Amélioration', court: 'Amélioration' },
	{ code: 'nouveaute', libelle: 'Nouvelle fonctionnalité', court: 'Nouveauté' },
]

/** Couleurs des barres de répartition par type (maquette des statistiques). */
export const COULEURS_TYPES: Record<TypeTicket, string> = {
	bug: '#DC2626',
	amelioration: '#2563EB',
	nouveaute: '#059669',
}

/** Couleurs de l'histogramme « Créés et terminés par mois ». */
export const COULEURS_GRAPHIQUE = { crees: '#93C5FD', termines: '#1D4ED8' } as const

export function libelleType(code: TypeTicket, court = false): string {
	const type = TYPES.find((t) => t.code === code)
	return type ? (court ? type.court : type.libelle) : code
}

export const PRIORITES: readonly { code: PrioriteTicket; libelle: string }[] = [
	{ code: 'basse', libelle: 'Basse' },
	{ code: 'normale', libelle: 'Normale' },
	{ code: 'haute', libelle: 'Haute' },
]

export function libellePriorite(code: PrioriteTicket): string {
	return PRIORITES.find((p) => p.code === code)?.libelle ?? code
}

/**
 * Bouton d'action principal du détail d'un ticket (§ 12.3) : fait avancer le
 * ticket à l'étape suivante du Kanban, ou le rouvre s'il est fermé.
 */
export function actionPrincipale(code: StatutTicket): { libelle: string; cible: StatutTicket } {
	switch (code) {
		case 'a_trier':
			return { libelle: 'Passer à faire', cible: 'a_faire' }
		case 'a_faire':
			return { libelle: 'Démarrer', cible: 'en_cours' }
		case 'en_cours':
			return { libelle: 'Passer en test', cible: 'en_test' }
		case 'en_test':
			return { libelle: 'Marquer comme fait', cible: 'fait' }
		default:
			return { libelle: 'Rouvrir', cible: 'a_faire' }
	}
}
