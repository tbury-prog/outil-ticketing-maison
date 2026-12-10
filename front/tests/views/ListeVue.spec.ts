import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import type { applications, categories, membres, types } from '@/api/referentiels'
import * as api from '@/api/tickets'
import type { exporter, lister } from '@/api/tickets'
import * as fichier from '@/domaine/fichier'
import type { enregistrerFichier } from '@/domaine/fichier'
import { useNotificationsStore } from '@/stores/notifications'
import { TYPES_DE_DEPART } from '../fabriques'
import ListeVue from '@/views/ListeVue.vue'

vi.mock('@/api/tickets', () => ({
	lister: vi.fn<typeof lister>(async () => ({
		data: [],
		meta: { page: 1, per_page: 50, total: 0, estimation_heures: 0 },
	})),
	exporter: vi.fn<typeof exporter>(),
}))
vi.mock('@/api/referentiels', () => ({
	applications: vi.fn<typeof applications>(async () => []),
	membres: vi.fn<typeof membres>(async () => []),
	types: vi.fn<typeof types>(async () => TYPES_DE_DEPART),
	categories: vi.fn<typeof categories>(async () => []),
}))
vi.mock('@/domaine/fichier', () => ({ enregistrerFichier: vi.fn<typeof enregistrerFichier>() }))

async function monter(url: string) {
	const pinia = createPinia()
	setActivePinia(pinia)
	const router = createRouter({
		history: createMemoryHistory(),
		routes: [
			{ path: '/liste', name: 'liste', component: ListeVue },
			{ path: '/tickets/:reference', name: 'ticket', component: { template: '<div />' } },
		],
	})
	await router.push(url)
	const vue = mount(ListeVue, { global: { plugins: [pinia, router] } })
	await flushPromises()
	return vue
}

const boutonExport = (vue: Awaited<ReturnType<typeof monter>>) =>
	vue.findAll('button').find((b) => b.text().includes('Exporter Excel'))!

describe('ListeVue — export Excel', () => {
	beforeEach(() => {
		localStorage.clear()
		vi.mocked(api.exporter).mockReset()
		vi.mocked(fichier.enregistrerFichier).mockReset()
	})

	it('exporte avec les filtres, le tri et les colonnes affichés', async () => {
		const xlsx = new Blob(['xlsx'])
		vi.mocked(api.exporter).mockResolvedValue({ fichier: xlsx, nom: 'tickets_2026-12-10.xlsx' })
		const vue = await monter('/liste?type=bug&sort=priorite&masquees=categorie,demandeur')

		await boutonExport(vue).trigger('click')
		await flushPromises()

		expect(api.exporter).toHaveBeenCalledWith(
			expect.objectContaining({
				type: ['bug'],
				sort: 'priorite',
				statut: ['a_trier', 'a_faire', 'en_cours', 'en_test'],
			}),
			['application', 'type', 'priorite', 'estimation', 'statut', 'assigne', 'creation'],
		)
		expect(fichier.enregistrerFichier).toHaveBeenCalledWith(xlsx, 'tickets_2026-12-10.xlsx')
	})

	it('affiche un message si l’export échoue', async () => {
		vi.mocked(api.exporter).mockRejectedValue(new Error('boum'))
		const vue = await monter('/liste')

		await boutonExport(vue).trigger('click')
		await flushPromises()

		expect(useNotificationsStore().liste[0]?.message).toContain('Export impossible')
		expect(boutonExport(vue).attributes('disabled')).toBeUndefined()
	})
})
