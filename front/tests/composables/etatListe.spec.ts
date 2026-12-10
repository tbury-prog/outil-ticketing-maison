import { beforeEach, describe, expect, it } from 'vitest'
import {
	CLE_STOCKAGE,
	colonnesExport,
	depuisQuery,
	enregistrerPreferences,
	etatParDefaut,
	lirePreferences,
	parametresApi,
	versQuery,
} from '@/composables/etatListe'

describe('état de la liste', () => {
	beforeEach(() => localStorage.clear())

	it('n’écrit dans l’URL que ce qui diffère des valeurs par défaut', () => {
		expect(versQuery(etatParDefaut())).toEqual({})
		expect(
			versQuery({
				...etatParDefaut(),
				q: 'facture',
				statut: ['fait', 'refuse'],
				grouper: 'categorie',
				page: 3,
				masquees: ['type', 'demandeur'],
			}),
		).toEqual({
			q: 'facture',
			statut: 'fait,refuse',
			grouper: 'categorie',
			page: '3',
			masquees: 'type,demandeur',
		})
	})

	it('relit l’URL qu’il a écrite', () => {
		const etat = {
			...etatParDefaut(),
			application: 'CRM',
			statut: 'tous' as const,
			type: 'bug' as const,
			sort: 'priorite',
		}
		expect(depuisQuery(versQuery(etat) as never, etatParDefaut())).toEqual(etat)
	})

	it('ignore les valeurs inconnues de l’URL', () => {
		const etat = depuisQuery(
			{
				statut: 'perdu',
				type: 'Pas un code !',
				grouper: 'x',
				sort: 'titre;drop',
				page: '-2',
				masquees: 'type,inconnue',
			},
			etatParDefaut(),
		)
		expect(etat).toEqual({ ...etatParDefaut(), masquees: ['type'] })
	})

	it('accepte le code d’un type créé dans l’administration', () => {
		expect(depuisQuery({ type: 'question' }, etatParDefaut()).type).toBe('question')
	})

	it('enregistre les préférences sans la recherche ni la page', () => {
		enregistrerPreferences({
			...etatParDefaut(),
			q: 'secret',
			page: 4,
			grouper: 'assigne',
			masquees: ['demandeur'],
		})
		expect(localStorage.getItem(CLE_STOCKAGE)).not.toContain('secret')
		expect(lirePreferences()).toEqual({
			...etatParDefaut(),
			grouper: 'assigne',
			masquees: ['demandeur'],
		})
	})

	it('résiste à des préférences illisibles', () => {
		localStorage.setItem(CLE_STOCKAGE, '{pas du json')
		expect(lirePreferences()).toEqual(etatParDefaut())
	})

	it('construit les paramètres de l’API, regroupement en tête du tri', () => {
		expect(parametresApi(etatParDefaut(), 25)).toEqual({
			sort: '-created_at',
			page: 1,
			per_page: 25,
			statut: ['a_trier', 'a_faire', 'en_cours', 'en_test'],
		})
		expect(
			parametresApi(
				{ ...etatParDefaut(), statut: 'tous', grouper: 'application', q: ' x ' },
				50,
			),
		).toEqual({ sort: 'application,-created_at', page: 1, per_page: 50, q: 'x' })
	})

	it('exporte les colonnes affichées, catégorie et sous-catégorie ensemble', () => {
		expect(colonnesExport(etatParDefaut())).toEqual([
			'application',
			'categorie',
			'sous_categorie',
			'type',
			'priorite',
			'estimation',
			'statut',
			'assigne',
			'demandeur',
			'creation',
		])
		expect(
			colonnesExport({ ...etatParDefaut(), masquees: ['categorie', 'type', 'demandeur'] }),
		).toEqual(['application', 'priorite', 'estimation', 'statut', 'assigne', 'creation'])
	})
})
