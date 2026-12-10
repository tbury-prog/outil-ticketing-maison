import { flushPromises, mount, RouterLinkStub } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { useKanbanStore } from '@/stores/kanban'
import { useSessionStore } from '@/stores/session'
import type { applications, categories, membres, types } from '@/api/referentiels'
import * as api from '@/api/tickets'
import type { deplacer, lister, supprimer } from '@/api/tickets'
import type { Role } from '@/types/api'
import KanbanVue from '@/views/KanbanVue.vue'
import { unTicket, TYPES_DE_DEPART } from '../fabriques'

vi.mock('@/api/tickets', () => ({
	lister: vi.fn<typeof lister>(async (p) => {
		const tickets = p.statut?.[0] === 'a_faire' ? [unTicket({ titre: 'Carte visible' })] : []
		return {
			data: tickets,
			meta: { page: 1, per_page: 100, total: tickets.length, estimation_heures: 0 },
		}
	}),
	deplacer: vi.fn<typeof deplacer>(),
	supprimer: vi.fn<typeof supprimer>(async () => {}),
}))
vi.mock('@/api/referentiels', () => ({
	applications: vi.fn<typeof applications>(async () => []),
	membres: vi.fn<typeof membres>(async () => []),
	types: vi.fn<typeof types>(async () => TYPES_DE_DEPART),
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
		global: { plugins: [pinia], stubs: { RouterLink: RouterLinkStub, teleport: true } },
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

	describe('poubelle', () => {
		/** Simule vuedraggable : la carte quitte « À faire » et arrive dans la poubelle. */
		async function deposerDansLaPoubelle(vue: Awaited<ReturnType<typeof monterEn>>) {
			const [colonne] = vue
				.findAllComponents({ name: 'draggable' })
				.filter((d) => d.classes('cartes'))
				.slice(1)
			const poubelle = vue
				.findAllComponents({ name: 'draggable' })
				.find((d) => d.classes('poubelle'))!
			colonne!.vm.$emit('start')
			await vue.vm.$nextTick()
			expect(poubelle.classes()).toContain('visible')

			const kanban = useKanbanStore()
			const [carte] = kanban.colonnes.a_faire.splice(0, 1)
			poubelle.vm.$emit('change', { added: { element: carte, newIndex: 0 } })
			colonne!.vm.$emit('end')
			await flushPromises()
			return carte!
		}

		it('n’existe que pour les admins (§ 6.7)', async () => {
			expect((await monterEn('membre')).find('.poubelle').exists()).toBe(false)
			const vue = await monterEn('admin')
			expect(vue.find('.poubelle').exists()).toBe(true)
			expect(vue.find('.poubelle').classes()).not.toContain('visible')
		})

		it('demande confirmation, et Annuler remet la carte en place', async () => {
			const vue = await monterEn('admin')
			const carte = await deposerDansLaPoubelle(vue)

			const fenetre = vue.get('[role="dialog"]')
			expect(fenetre.text()).toContain(`Supprimer ${carte.reference} ?`)
			await fenetre
				.findAll('button')
				.find((b) => b.text() === 'Annuler')!
				.trigger('click')

			expect(api.supprimer).not.toHaveBeenCalled()
			expect(useKanbanStore().colonnes.a_faire).toEqual([carte])
			expect(vue.find('[role="dialog"]').exists()).toBe(false)
		})

		it('supprime le ticket une fois confirmé', async () => {
			const vue = await monterEn('admin')
			const carte = await deposerDansLaPoubelle(vue)

			await vue
				.get('[role="dialog"]')
				.findAll('button')
				.find((b) => b.text() === 'Supprimer')!
				.trigger('click')
			await flushPromises()

			expect(api.supprimer).toHaveBeenCalledWith(carte.reference)
			expect(useKanbanStore().colonnes.a_faire).toEqual([])
			expect(vue.text()).not.toContain('Carte visible')
		})
	})
})
