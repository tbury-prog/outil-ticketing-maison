import { describe, expect, it } from 'vitest'
import {
	actionPrincipale,
	libellePriorite,
	libelleType,
	statut,
	STATUTS,
	STATUTS_OUVERTS,
} from '@/domaine/referentiel'

describe('référentiel', () => {
	it('liste les statuts dans l’ordre du Kanban (§ 6.1)', () => {
		expect(STATUTS.map((s) => s.code)).toEqual([
			'a_trier',
			'a_faire',
			'en_cours',
			'en_test',
			'fait',
			'refuse',
		])
		expect(STATUTS_OUVERTS).toEqual(['a_trier', 'a_faire', 'en_cours', 'en_test'])
	})

	it('donne le libellé d’un statut et refuse un code inconnu', () => {
		expect(statut('refuse').libelle).toBe('Refusé')
		expect(() => statut('inconnu' as never)).toThrow('Statut inconnu')
	})

	it('donne les libellés des types et des priorités', () => {
		expect(libelleType('nouveaute')).toBe('Nouvelle fonctionnalité')
		expect(libelleType('nouveaute', true)).toBe('Nouveauté')
		expect(libellePriorite('haute')).toBe('Haute')
	})

	it.each([
		['a_trier', 'Passer à faire', 'a_faire'],
		['a_faire', 'Démarrer', 'en_cours'],
		['en_cours', 'Passer en test', 'en_test'],
		['en_test', 'Marquer comme fait', 'fait'],
		['fait', 'Rouvrir', 'a_faire'],
		['refuse', 'Rouvrir', 'a_faire'],
	] as const)('propose l’action principale du statut %s', (code, libelle, cible) => {
		expect(actionPrincipale(code)).toEqual({ libelle, cible })
	})
})
