import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import * as api from '@/api/statistiques'
import type { lire } from '@/api/statistiques'
import type { applications, categories, membres, types } from '@/api/referentiels'
import type { Statistiques } from '@/types/api'
import { TYPES_DE_DEPART } from '../fabriques'
import StatistiquesVue from '@/views/StatistiquesVue.vue'

vi.mock('@/api/statistiques', () => ({ lire: vi.fn<typeof lire>() }))
vi.mock('@/api/referentiels', () => ({
	applications: vi.fn<typeof applications>(async () => [
		{ code: 'CRM', nom: 'CRM', prefixe: 'CRM', active: true } as never,
	]),
	membres: vi.fn<typeof membres>(async () => []),
	types: vi.fn<typeof types>(async () => TYPES_DE_DEPART),
	categories: vi.fn<typeof categories>(async () => []),
}))

function statistiques(valeurs: Partial<Statistiques> = {}): Statistiques {
	return {
		periode: { du: '2026-07-01', au: '2026-12-10' },
		application: null,
		ouverts: { total: 13, a_trier: 3 },
		termines_ce_mois: { total: 4, mois_precedent: 11 },
		delai_moyen_jours: 6.5,
		temps_restant: { heures: 61, non_estimes: 2 },
		par_mois: [
			{ mois: '2026-11', crees: 10, termines: 11 },
			{ mois: '2026-12', crees: 6, termines: 4 },
		],
		repartition: {
			par_application: [{ code: 'CRM', nom: 'CRM', total: 8 }],
			par_type: [
				{ type: 'bug', libelle: 'Bug', couleur: '#DC2626', total: 2 },
				{ type: 'amelioration', libelle: 'Amélioration', couleur: '#2563EB', total: 6 },
				{ type: 'nouveaute', libelle: 'Nouveauté', couleur: '#059669', total: 5 },
			],
		},
		plus_anciens: [
			{
				reference: 'API-8',
				titre: 'Documenter les endpoints',
				statut: 'a_faire',
				created_at: '2026-10-23T08:00:00Z',
				age_jours: 48,
			},
		],
		...valeurs,
	}
}

async function monter(url = '/statistiques') {
	setActivePinia(createPinia())
	const router = createRouter({
		history: createMemoryHistory(),
		routes: [
			{ path: '/statistiques', name: 'statistiques', component: StatistiquesVue },
			{ path: '/tickets/:reference', name: 'ticket', component: { template: '<div />' } },
		],
	})
	await router.push(url)
	const vue = mount(StatistiquesVue, {
		global: { plugins: [router], stubs: { HistogrammeMensuel: true } },
	})
	await flushPromises()
	return { vue, router }
}

describe('StatistiquesVue', () => {
	beforeEach(() => {
		vi.useFakeTimers({ now: new Date('2026-12-10T10:00:00Z'), toFake: ['Date'] })
		vi.mocked(api.lire).mockReset().mockResolvedValue(statistiques())
	})

	it('demande les 6 derniers mois par défaut et affiche les 4 tuiles', async () => {
		const { vue } = await monter()

		expect(api.lire).toHaveBeenCalledWith({
			du: '2026-07-01',
			au: '2026-12-10',
			application: null,
		})
		expect(vue.text()).toContain('Juillet → décembre 2026')
		const tuiles = vue.findAll('.tuile').map((t) => t.text())
		expect(tuiles[0]).toContain('13')
		expect(tuiles[0]).toContain('dont 3 à trier')
		expect(tuiles[1]).toContain('11 le mois dernier')
		expect(tuiles[2]).toContain('6,5 j')
		expect(tuiles[3]).toContain('61 h')
		expect(tuiles[3]).toContain('2 non estimés')
	})

	it('affiche « — » sans ticket fait sur la période', async () => {
		vi.mocked(api.lire).mockResolvedValue(statistiques({ delai_moyen_jours: null }))
		const { vue } = await monter()

		expect(vue.findAll('.tuile')[2]!.text()).toContain('—')
	})

	it('dessine les barres de répartition en part des tickets ouverts', async () => {
		const { vue } = await monter()

		const largeurs = vue
			.findAll('.jauge > span')
			.map((s) => (s.element as HTMLElement).style.width)
		expect(largeurs).toEqual(['62%', '15%', '46%', '38%'])
	})

	it('liste les plus anciens avec un lien vers le détail', async () => {
		const { vue } = await monter()

		const ligne = vue.get('.anciens tbody tr')
		expect(ligne.text()).toContain('API-8')
		expect(ligne.text()).toContain('À faire')
		expect(ligne.text()).toContain('48 j')
		expect(ligne.get('a').attributes('href')).toBe('/tickets/API-8')
	})

	it('recharge à chaque changement de période ou d’application, et le garde dans l’URL', async () => {
		const { vue, router } = await monter()

		await vue.get('#s-periode').setValue('3m')
		await vue.get('#s-application').setValue('CRM')
		await flushPromises()

		expect(api.lire).toHaveBeenLastCalledWith({
			du: '2026-10-01',
			au: '2026-12-10',
			application: 'CRM',
		})
		expect(router.currentRoute.value.query).toEqual({ periode: '3m', application: 'CRM' })
	})

	it('relit une période personnalisée depuis l’URL', async () => {
		await monter('/statistiques?periode=perso&du=2026-02-10&au=2026-04-05')

		expect(api.lire).toHaveBeenCalledWith({
			du: '2026-02-10',
			au: '2026-04-05',
			application: null,
		})
	})

	it('refuse une fin avant le début, sans appeler l’API', async () => {
		const { vue } = await monter('/statistiques?periode=perso&du=2026-05-10&au=2026-04-05')

		expect(api.lire).not.toHaveBeenCalled()
		expect(vue.get('[role="alert"]').text()).toBe(
			'La date de fin doit suivre la date de début.',
		)
	})
})
