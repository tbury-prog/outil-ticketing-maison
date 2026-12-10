import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import * as api from '@/api/tickets'
import type { deplacer, lister, supprimer } from '@/api/tickets'
import { positionCible, useKanbanStore } from '@/stores/kanban'
import type { Page, StatutTicket, Ticket } from '@/types/api'
import { unTicket } from '../fabriques'

vi.mock('@/api/tickets', () => ({
	lister: vi.fn<typeof lister>(),
	deplacer: vi.fn<typeof deplacer>(),
	supprimer: vi.fn<typeof supprimer>(),
}))

function page(tickets: Ticket[], estimation = 0): Page<Ticket> {
	return {
		data: tickets,
		meta: { page: 1, per_page: 100, total: tickets.length, estimation_heures: estimation },
	} as Page<Ticket>
}

describe('positionCible', () => {
	const colonne = [
		unTicket({ position: 0 }),
		unTicket({ position: 4 }),
		unTicket({ position: 7 }),
	]

	it('prend la position de la carte suivante', () => {
		expect(positionCible(colonne, 0)).toBe(4)
		expect(positionCible(colonne, 1)).toBe(7)
	})

	it('prend la position de la précédente + 1 en bas de colonne', () => {
		expect(positionCible(colonne, 2)).toBe(5)
	})

	it('vaut 0 dans une colonne vide', () => {
		expect(positionCible([unTicket()], 0)).toBe(0)
	})
})

describe('store du Kanban', () => {
	beforeEach(() => {
		setActivePinia(createPinia())
		vi.mocked(api.lister).mockReset()
		vi.mocked(api.deplacer).mockReset()
	})

	it('charge une colonne par statut, avec ses totaux et estimations', async () => {
		vi.mocked(api.lister).mockImplementation(async (p) =>
			page(p.statut![0] === 'a_faire' ? [unTicket(), unTicket()] : [], 3),
		)
		const kanban = useKanbanStore()
		await kanban.charger()

		expect(api.lister).toHaveBeenCalledTimes(6)
		expect(kanban.colonnes.a_faire).toHaveLength(2)
		expect(kanban.totaux.a_faire).toBe(2)
		expect(kanban.nombreTickets).toBe(2)
		// Seuls les 4 statuts ouverts comptent dans les heures restantes.
		expect(kanban.heuresRestantes).toBe(12)
	})

	it('limite Fait et Refusé aux 30 derniers jours, sauf « Voir tout »', async () => {
		vi.mocked(api.lister).mockResolvedValue(page([]))
		const kanban = useKanbanStore()
		await kanban.charger()
		const parametres = (statut: StatutTicket) =>
			[...vi.mocked(api.lister).mock.calls]
				.reverse()
				.find(([p]) => p.statut![0] === statut)![0]

		expect(parametres('fait').termine_depuis).toMatch(/^\d{4}-\d{2}-\d{2}$/)
		expect(parametres('a_faire').termine_depuis).toBeUndefined()

		await kanban.basculerVoirTout('fait')
		expect(parametres('fait').termine_depuis).toBeUndefined()
	})

	it('transmet les filtres à l’API', async () => {
		vi.mocked(api.lister).mockResolvedValue(page([]))
		const kanban = useKanbanStore()
		Object.assign(kanban.filtres, { application: 'CRM', assigne: 'aucun', q: ' facture ' })
		await kanban.charger()

		expect(api.lister).toHaveBeenCalledWith(
			expect.objectContaining({ application: ['CRM'], assigne: 'aucun', q: 'facture' }),
		)
	})

	describe('déplacement', () => {
		let carte: Ticket
		let kanban: ReturnType<typeof useKanbanStore>

		beforeEach(() => {
			kanban = useKanbanStore()
			carte = unTicket({ statut: 'a_faire', position: 0, estimation_heures: 2 })
			kanban.colonnes.a_faire = [carte]
			kanban.colonnes.en_cours = [
				unTicket({ statut: 'en_cours', position: 0 }),
				unTicket({ statut: 'en_cours', position: 1 }),
			]
			Object.assign(kanban.totaux, { a_faire: 1, en_cours: 2 })
			Object.assign(kanban.estimations, { a_faire: 2, en_cours: 0 })
		})

		/** Simule vuedraggable : la carte passe en 2e place de « En cours ». */
		function glisserEnDeuxiemePlace(): void {
			kanban.memoriser()
			kanban.colonnes.a_faire.splice(0, 1)
			kanban.colonnes.en_cours.splice(1, 0, carte)
		}

		it('met à jour les positions tout de suite, puis appelle l’API', async () => {
			vi.mocked(api.deplacer).mockImplementation(async () => ({
				...carte,
				statut_public: 'en_cours',
			}))
			glisserEnDeuxiemePlace()
			const promesse = kanban.deplacer(carte, 'en_cours', 1)

			// Optimiste : avant même la réponse.
			expect(carte.statut).toBe('en_cours')
			expect(carte.position).toBe(1)
			expect(kanban.colonnes.en_cours.map((t) => t.position)).toEqual([0, 1, 2])
			expect(kanban.totaux).toMatchObject({ a_faire: 0, en_cours: 3 })
			expect(kanban.estimations).toMatchObject({ a_faire: 0, en_cours: 2 })

			await promesse
			expect(api.deplacer).toHaveBeenCalledWith(carte.reference, 'en_cours', 1, undefined)
			expect(carte.statut_public).toBe('en_cours')
		})

		it('remet tout en place si l’API refuse', async () => {
			vi.mocked(api.deplacer).mockRejectedValue(new Error('refusé'))
			const enCours = [...kanban.colonnes.en_cours]
			glisserEnDeuxiemePlace()

			await expect(kanban.deplacer(carte, 'en_cours', 1)).rejects.toThrow('refusé')

			expect(kanban.colonnes.a_faire).toEqual([carte])
			expect(kanban.colonnes.en_cours).toEqual(enCours)
			expect(carte).toMatchObject({ statut: 'a_faire', position: 0 })
			expect(enCours.map((t) => t.position)).toEqual([0, 1])
			expect(kanban.totaux).toMatchObject({ a_faire: 1, en_cours: 2 })
			expect(kanban.estimations).toMatchObject({ a_faire: 2, en_cours: 0 })
		})

		it('envoie le commentaire de refus', async () => {
			vi.mocked(api.deplacer).mockResolvedValue({ ...carte, statut: 'refuse' })
			kanban.memoriser()
			kanban.colonnes.a_faire.splice(0, 1)
			kanban.colonnes.refuse.push(carte)

			await kanban.deplacer(carte, 'refuse', 0, 'Doublon')

			expect(api.deplacer).toHaveBeenCalledWith(carte.reference, 'refuse', 0, 'Doublon')
		})

		/** Simule vuedraggable : la carte quitte « À faire » pour la poubelle. */
		function glisserDansLaPoubelle(): void {
			kanban.memoriser()
			kanban.colonnes.a_faire.splice(0, 1)
		}

		it('supprime une carte déposée dans la poubelle et met à jour les compteurs', async () => {
			vi.mocked(api.supprimer).mockResolvedValue()
			glisserDansLaPoubelle()

			await kanban.supprimer(carte)

			expect(api.supprimer).toHaveBeenCalledWith(carte.reference)
			expect(kanban.colonnes.a_faire).toEqual([])
			expect(kanban.totaux.a_faire).toBe(0)
			expect(kanban.estimations.a_faire).toBe(0)
		})

		it('remet la carte en place si la suppression est refusée', async () => {
			vi.mocked(api.supprimer).mockRejectedValue(new Error('interdit'))
			glisserDansLaPoubelle()

			await expect(kanban.supprimer(carte)).rejects.toThrow('interdit')

			expect(kanban.colonnes.a_faire).toEqual([carte])
			expect(kanban.totaux.a_faire).toBe(1)
			expect(kanban.estimations.a_faire).toBe(2)
		})

		it('annule un dépôt (refus abandonné)', () => {
			glisserEnDeuxiemePlace()
			kanban.annuler()

			expect(kanban.colonnes.a_faire).toEqual([carte])
			expect(kanban.colonnes.en_cours).toHaveLength(2)
		})
	})
})
