import { flushPromises, mount } from '@vue/test-utils'
import { AxiosError } from 'axios'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import * as api from '@/api/administration'
import type {
	creerApplication,
	creerCategorie,
	modifierApplication,
	modifierCategorie,
	supprimerApplication,
	supprimerCategorie,
} from '@/api/administration'
import * as apiReferentiels from '@/api/referentiels'
import type { applications, categories, membres, types } from '@/api/referentiels'
import { TYPES_DE_DEPART } from '../../fabriques'
import OngletReferentiels from '@/components/administration/OngletReferentiels.vue'
import { useNotificationsStore } from '@/stores/notifications'

vi.mock('@/api/administration', () => ({
	creerApplication: vi.fn<typeof creerApplication>(),
	modifierApplication: vi.fn<typeof modifierApplication>(),
	creerCategorie: vi.fn<typeof creerCategorie>(),
	modifierCategorie: vi.fn<typeof modifierCategorie>(),
	supprimerApplication: vi.fn<typeof supprimerApplication>(async () => {}),
	supprimerCategorie: vi.fn<typeof supprimerCategorie>(async () => {}),
}))
vi.mock('@/api/referentiels', () => ({
	applications: vi.fn<typeof applications>(),
	membres: vi.fn<typeof membres>(async () => []),
	types: vi.fn<typeof types>(async () => TYPES_DE_DEPART),
	categories: vi.fn<typeof categories>(),
}))

const crm = { code: 'CRM', nom: 'CRM', prefixe: 'CRM', active: true }
const guides = { code: 'GUIDES', nom: 'Guides touristiques', prefixe: 'GUI', active: true }
const contacts = {
	id: 3,
	nom: 'Contacts',
	parent_id: null,
	ordre: 1,
	active: true,
	sous_categories: [{ id: 4, nom: 'Recherche', parent_id: 3, ordre: 0, active: true }],
}

async function monter() {
	const onglet = mount(OngletReferentiels, { global: { stubs: { teleport: true } } })
	await flushPromises()
	return onglet
}

const boutons = (onglet: Awaited<ReturnType<typeof monter>>, texte: string) =>
	onglet.findAll('button').filter((b) => b.text() === texte)

describe('OngletReferentiels — suppression', () => {
	beforeEach(() => {
		setActivePinia(createPinia())
		vi.clearAllMocks()
		vi.mocked(apiReferentiels.applications).mockResolvedValue([crm, guides] as never)
		vi.mocked(apiReferentiels.categories).mockResolvedValue([contacts] as never)
		vi.spyOn(window, 'confirm').mockReturnValue(true)
	})
	afterEach(() => vi.restoreAllMocks())

	it('propose de supprimer l’application et chaque catégorie', async () => {
		const onglet = await monter()
		// 1 pour l'application, 1 par ligne de catégorie (catégorie et sous-catégorie).
		expect(boutons(onglet, 'Supprimer')).toHaveLength(3)
	})

	it('supprime une catégorie après confirmation, en annonçant ses sous-catégories', async () => {
		const onglet = await monter()
		await boutons(onglet, 'Supprimer')[1]!.trigger('click')
		await flushPromises()

		expect(window.confirm).toHaveBeenCalledWith(
			expect.stringContaining('Contacts et ses sous-catégories'),
		)
		expect(api.supprimerCategorie).toHaveBeenCalledWith(3)
	})

	it('ne supprime rien sans confirmation', async () => {
		vi.mocked(window.confirm).mockReturnValue(false)
		const onglet = await monter()
		await boutons(onglet, 'Supprimer')[0]!.trigger('click')

		expect(api.supprimerApplication).not.toHaveBeenCalled()
	})

	it('supprime l’application puis sélectionne la suivante', async () => {
		const onglet = await monter()
		vi.mocked(apiReferentiels.applications).mockResolvedValue([guides] as never)
		await boutons(onglet, 'Supprimer')[0]!.trigger('click')
		await flushPromises()

		expect(api.supprimerApplication).toHaveBeenCalledWith('CRM')
		expect(onglet.get('#titre-application').text()).toBe('Guides touristiques')
	})

	it('affiche le refus de l’API quand l’élément sert déjà', async () => {
		vi.mocked(api.supprimerCategorie).mockRejectedValue(
			new AxiosError('422', 'ERR_BAD_REQUEST', undefined, undefined, {
				status: 422,
				data: {
					message: 'Données invalides',
					errors: {
						categorie: [
							'La catégorie est utilisée par 2 tickets : désactivez-la plutôt.',
						],
					},
				},
			} as never),
		)
		const onglet = await monter()
		await boutons(onglet, 'Supprimer')[2]!.trigger('click')
		await flushPromises()

		expect(useNotificationsStore().liste.map((n) => n.message)).toContain(
			'La catégorie est utilisée par 2 tickets : désactivez-la plutôt.',
		)
	})
})
