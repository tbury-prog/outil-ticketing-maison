import { describe, expect, it } from 'vitest'
import { phraseHistorique } from '@/domaine/historique'
import { uneLigne, TYPES_DE_DEPART } from '../fabriques'

describe('phrases de l’historique', () => {
	it.each([
		[{ action: 'creation' }, 'a créé le ticket'],
		[{ action: 'suppression' }, 'a supprimé le ticket'],
		[{ action: 'commentaire', nouvelle_valeur: 'publique' }, 'a ajouté un commentaire public'],
		[{ action: 'commentaire', nouvelle_valeur: 'interne' }, 'a ajouté un commentaire'],
		[{ action: 'suppression_commentaire' }, 'a supprimé un commentaire'],
	])('décrit l’action %o', (ligne, phrase) => {
		expect(phraseHistorique(uneLigne(ligne))).toBe(phrase)
	})

	it('traduit les valeurs des statuts, types et priorités', () => {
		expect(
			phraseHistorique(
				uneLigne({
					champ: 'statut',
					ancienne_valeur: 'a_faire',
					nouvelle_valeur: 'en_cours',
				}),
			),
		).toBe('a changé le statut : À faire → En cours')
		expect(
			phraseHistorique(
				uneLigne({ champ: 'type', ancienne_valeur: 'bug', nouvelle_valeur: 'nouveaute' }),
				TYPES_DE_DEPART,
			),
		).toBe('a changé le type : Bug → Nouvelle fonctionnalité')
		expect(
			phraseHistorique(
				uneLigne({
					champ: 'priorite',
					ancienne_valeur: 'normale',
					nouvelle_valeur: 'haute',
				}),
			),
		).toBe('a changé la priorité : Normale → Haute')
		expect(
			phraseHistorique(
				uneLigne({
					champ: 'categorie',
					ancienne_valeur: null,
					nouvelle_valeur: 'Factures',
				}),
			),
		).toBe('a changé la catégorie : — → Factures')
	})

	it('décrit l’estimation', () => {
		const ligne = (avant: string | null, apres: string | null) =>
			phraseHistorique(
				uneLigne({
					champ: 'estimation_heures',
					ancienne_valeur: avant,
					nouvelle_valeur: apres,
				}),
			)
		expect(ligne(null, '2.5')).toBe('a estimé le ticket à 2,5 h')
		expect(ligne('2.5', null)).toBe("a retiré l'estimation")
		expect(ligne('1', '3')).toBe("a changé l'estimation : 1 h → 3 h")
	})

	it('décrit l’assignation', () => {
		expect(phraseHistorique(uneLigne({ champ: 'assigne', nouvelle_valeur: 'Tom Bury' }))).toBe(
			'a assigné le ticket à Tom B.',
		)
		expect(phraseHistorique(uneLigne({ champ: 'assigne', ancienne_valeur: 'Tom Bury' }))).toBe(
			"a retiré l'assignation (Tom B.)",
		)
	})

	it('ne recopie pas le titre ni la description', () => {
		expect(
			phraseHistorique(
				uneLigne({ champ: 'description', ancienne_valeur: 'a', nouvelle_valeur: 'b' }),
			),
		).toBe('a modifié la description')
	})

	it('garde le code d’un type inconnu (supprimé depuis)', () => {
		expect(
			phraseHistorique(
				uneLigne({ champ: 'type', ancienne_valeur: 'question', nouvelle_valeur: 'bug' }),
				TYPES_DE_DEPART,
			),
		).toBe('a changé le type : question → Bug')
	})
})
