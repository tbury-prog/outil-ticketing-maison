import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import BarreLaterale from '@/components/mise-en-page/BarreLaterale.vue'
import { useSessionStore } from '@/stores/session'
import type { Role } from '@/types/api'

const vide = { template: '<div />' }

async function monter(role: Role = 'admin') {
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
	const router = createRouter({
		history: createMemoryHistory(),
		routes: [
			'kanban',
			'liste',
			'statistiques',
			'administration',
			'mon-compte',
			'connexion',
		].map((name) => ({ path: `/${name}`, name, component: vide })),
	})
	await router.push('/kanban')
	const barre = mount(BarreLaterale, { global: { plugins: [pinia, router] } })
	await flushPromises()
	return barre
}

describe('BarreLaterale', () => {
	beforeEach(() => localStorage.clear())

	it('affiche une icône à côté de chaque entrée', async () => {
		const barre = await monter()
		const liens = barre.findAll('.lien')

		expect(liens.map((l) => l.text())).toEqual([
			'Kanban',
			'Liste',
			'Statistiques',
			'Paramètres',
			'Mon mot de passe',
			'Se déconnecter',
		])
		for (const lien of liens) expect(lien.find('svg').exists()).toBe(true)
	})

	it('cache l’administration aux non-admins', async () => {
		const barre = await monter('membre')
		expect(barre.text()).not.toContain('Paramètres')
	})

	it('se replie et se déplie, en gardant les libellés pour les lecteurs d’écran', async () => {
		const barre = await monter()
		const bouton = barre.get('button.languette')
		expect(bouton.attributes('aria-expanded')).toBe('true')

		await bouton.trigger('click')

		expect(barre.classes()).toContain('repliee')
		expect(bouton.attributes('aria-expanded')).toBe('false')
		expect(bouton.attributes('aria-label')).toBe('Déplier le menu')
		// Les libellés restent dans la page ; seul le CSS les masque.
		expect(barre.get('.lien').text()).toBe('Kanban')
		expect(barre.get('.lien').attributes('title')).toBe('Kanban')

		await bouton.trigger('click')
		expect(barre.classes()).not.toContain('repliee')
		expect(barre.get('.lien').attributes('title')).toBeUndefined()
	})

	it('retient le choix d’une visite à l’autre', async () => {
		await (await monter()).get('button.languette').trigger('click')
		expect(localStorage.getItem('tickets.barre-repliee')).toBe('1')

		expect((await monter()).classes()).toContain('repliee')
	})
})
