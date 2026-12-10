import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import * as api from '@/api/administration'
import type {
	creerJeton,
	creerService,
	jetons,
	modifierService,
	revoquerJeton,
	services,
} from '@/api/administration'
import type { applications, categories, membres, types } from '@/api/referentiels'
import { TYPES_DE_DEPART } from '../../fabriques'
import OngletServices from '@/components/administration/OngletServices.vue'
import type { Jeton, ServiceApi } from '@/types/api'

vi.mock('@/api/administration', () => ({
	services: vi.fn<typeof services>(),
	creerService: vi.fn<typeof creerService>(),
	modifierService: vi.fn<typeof modifierService>(),
	jetons: vi.fn<typeof jetons>(),
	creerJeton: vi.fn<typeof creerJeton>(),
	revoquerJeton: vi.fn<typeof revoquerJeton>(async () => {}),
}))
vi.mock('@/api/referentiels', () => ({
	applications: vi.fn<typeof applications>(async () => []),
	membres: vi.fn<typeof membres>(async () => []),
	types: vi.fn<typeof types>(async () => TYPES_DE_DEPART),
	categories: vi.fn<typeof categories>(async () => []),
}))

const crm: ServiceApi = {
	id: 4,
	nom: 'CRM',
	source: 'crm',
	application_defaut: null,
	actif: true,
	nombre_jetons: 1,
	created_at: '2026-12-01T08:00:00Z',
}
const cle: Jeton = {
	id: 9,
	nom: 'production',
	abilities: ['tickets:create'],
	derniere_utilisation: null,
	created_at: '2026-12-01T08:00:00Z',
}

async function monter() {
	const onglet = mount(OngletServices, { global: { stubs: { teleport: true } } })
	await flushPromises()
	return onglet
}

const bouton = (onglet: Awaited<ReturnType<typeof monter>>, texte: string) =>
	onglet.findAll('button').find((b) => b.text() === texte)!

describe('OngletServices', () => {
	beforeEach(() => {
		setActivePinia(createPinia())
		vi.clearAllMocks()
		vi.mocked(api.services).mockResolvedValue([{ ...crm }])
		vi.mocked(api.jetons).mockResolvedValue([cle])
		vi.spyOn(window, 'confirm').mockReturnValue(true)
	})
	afterEach(() => vi.restoreAllMocks())

	it('déplie les clés d’un service, sans jamais montrer leur valeur', async () => {
		const onglet = await monter()
		await bouton(onglet, "Clés d'API").trigger('click')
		await flushPromises()

		expect(api.jetons).toHaveBeenCalledWith(4)
		expect(onglet.get('#cles-4').text()).toContain('production')
		expect(onglet.get('#cles-4').text()).toContain('Jamais')
	})

	it('crée une clé avec les droits par défaut et l’affiche une seule fois', async () => {
		vi.mocked(api.creerJeton).mockResolvedValue({ jeton: cle, enClair: '12|secret' })
		const onglet = await monter()
		await bouton(onglet, "Clés d'API").trigger('click')
		await flushPromises()

		await bouton(onglet, '+ Nouvelle clé').trigger('click')
		await onglet.get('#cle-nom').setValue('recette')
		await onglet.get('#cles-4 form').trigger('submit')
		await flushPromises()

		expect(api.creerJeton).toHaveBeenCalledWith(4, 'recette', [
			'tickets:create',
			'tickets:read-own',
			'comments:create',
		])
		expect(onglet.get<HTMLInputElement>('#valeur-secrete').element.value).toBe('12|secret')
	})

	it('révoque une clé après confirmation', async () => {
		const onglet = await monter()
		await bouton(onglet, "Clés d'API").trigger('click')
		await flushPromises()
		await bouton(onglet, 'Révoquer').trigger('click')
		await flushPromises()

		expect(api.revoquerJeton).toHaveBeenCalledWith(4, 9)
	})

	it('désactive un service', async () => {
		vi.mocked(api.modifierService).mockResolvedValue({ ...crm, actif: false })
		const onglet = await monter()
		await bouton(onglet, 'Désactiver').trigger('click')
		await flushPromises()

		expect(api.modifierService).toHaveBeenCalledWith(4, { actif: false })
		expect(onglet.text()).toContain('Réactiver')
	})
})
