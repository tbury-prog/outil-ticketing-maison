import { mount, RouterLinkStub } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it } from 'vitest'
import CarteTicket from '@/components/tickets/CarteTicket.vue'
import { useReferentielsStore } from '@/stores/referentiels'
import { TYPES_DE_DEPART, unTicket } from '../../fabriques'

function monter(...valeurs: Parameters<typeof unTicket>) {
	return mount(CarteTicket, {
		props: { ticket: unTicket(...valeurs) },
		global: { stubs: { RouterLink: RouterLinkStub } },
	})
}

describe('CarteTicket', () => {
	beforeEach(() => {
		setActivePinia(createPinia())
		useReferentielsStore().types = TYPES_DE_DEPART
	})

	it('affiche le type avec son libellé et sa couleur', () => {
		const badge = monter({ type: 'nouveaute' }).get('.badge')

		expect(badge.text()).toBe('Nouvelle fonctionnalité')
		expect(badge.attributes('style')).toContain('--couleur: #059669')
	})

	it('affiche la référence, le titre, le chemin, la priorité et l’estimation', () => {
		const carte = monter({
			reference: 'CRM-42',
			titre: 'SIRET obligatoire',
			priorite: 'haute',
			estimation_heures: 2.5,
			categorie: { id: 2, nom: 'Fiche', parent: { id: 1, nom: 'Entreprises' } },
		})

		expect(carte.text()).toContain('CRM-42')
		expect(carte.text()).toContain('SIRET obligatoire')
		expect(carte.text()).toContain('CRM › Entreprises › Fiche')
		expect(carte.text()).toContain('Haute · 2,5 h')
	})

	it('ouvre le détail du ticket', () => {
		const lien = monter({ reference: 'API-7' }).getComponent(RouterLinkStub)
		expect(lien.props('to')).toEqual({ name: 'ticket', params: { reference: 'API-7' } })
	})

	it('affiche le texte sans l’interpréter comme du HTML', () => {
		const carte = monter({ titre: '<img src=x onerror=alert(1)>' })
		expect(carte.find('img[src="x"]').exists()).toBe(false)
		expect(carte.text()).toContain('<img src=x onerror=alert(1)>')
	})

	it('indique « à estimer » sans estimation', () => {
		expect(monter({ estimation_heures: null }).text()).toContain('à estimer')
	})
})
