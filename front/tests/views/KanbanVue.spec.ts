import { flushPromises, mount, RouterLinkStub } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { useSessionStore } from '@/stores/session'
import type { applications, categories, membres } from '@/api/referentiels'
import type { deplacer, lister } from '@/api/tickets'
import type { Role } from '@/types/api'
import KanbanVue from '@/views/KanbanVue.vue'
import { unTicket } from '../fabriques'

vi.mock('@/api/tickets', () => ({
	lister: vi.fn<typeof lister>(async (p) => {
		const tickets = p.statut?.[0] === 'a_faire' ? [unTicket({ titre: 'Carte visible' })] : []
		return {
			data: tickets,
			meta: { page: 1, per_page: 100, total: tickets.length, estimation_heures: 0 },
		}
	}),
	deplacer: vi.fn<typeof deplacer>(),
}))
vi.mock('@/api/referentiels', () => ({
	applications: vi.fn<typeof applications>(async () => []),
	membres: vi.fn<typeof membres>(async () => []),
	categories: vi.fn<typeof categories>(async () => []),
}))

async function monterEn(role: Role) {
	const pinia = createPinia()
	setActivePinia(pinia)
	useSessionStore().utilisateur = {
		id: 1,
		nom: 'Tom Bury',
		initiales: 'TB',
		email: 'tom@tickets.local',
		role,
		actif: true,
	}
	const vue = mount(KanbanVue, {
		global: { plugins: [pinia], stubs: { RouterLink: RouterLinkStub } },
	})
	await flushPromises()
	return vue
}

describe('KanbanVue', () => {
	beforeEach(() => vi.clearAllMocks())

	it('affiche les 6 colonnes et leurs cartes', async () => {
		const vue = await monterEn('membre')
		expect(vue.findAll('section.colonne')).toHaveLength(6)
		expect(vue.text()).toContain('Carte visible')
	})

	it('permet au membre de créer un ticket', async () => {
		const vue = await monterEn('membre')
		expect(vue.text()).toContain('+ Nouveau ticket')
	})

	it('laisse le lecteur en lecture seule : ni création ni glisser-déposer', async () => {
		const vue = await monterEn('lecteur')
		expect(vue.text()).toContain('Carte visible')
		expect(vue.text()).not.toContain('+ Nouveau ticket')
		const listes = vue.findAllComponents({ name: 'draggable' })
		expect(listes).toHaveLength(6)
		// L'option « disabled » est transmise telle quelle à SortableJS.
		for (const liste of listes) expect(liste.vm.$attrs.disabled).toBe(true)
	})
})
