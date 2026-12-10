import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import FenetreRefus from '@/components/tickets/FenetreRefus.vue'

describe('FenetreRefus', () => {
	// La fenêtre est rendue sur place plutôt que téléportée dans <body>.
	function monter() {
		return mount(FenetreRefus, {
			props: { reference: 'CRM-8' },
			global: { stubs: { teleport: true } },
		})
	}

	it('exige un commentaire public (§ 6.1)', async () => {
		const fenetre = monter()
		await fenetre.find('form').trigger('submit')

		expect(fenetre.text()).toContain('Expliquez le refus au demandeur.')
		expect(fenetre.emitted('confirmer')).toBeUndefined()
	})

	it('transmet le commentaire, sans les espaces autour', async () => {
		const fenetre = monter()
		await fenetre.find('textarea').setValue('  Doublon de CRM-3.  ')
		await fenetre.find('form').trigger('submit')

		expect(fenetre.emitted('confirmer')).toEqual([['Doublon de CRM-3.']])
	})

	it('peut être annulée', async () => {
		const fenetre = monter()
		const annuler = fenetre.findAll('button').find((b) => b.text() === 'Annuler')!
		await annuler.trigger('click')

		expect(fenetre.emitted('annuler')).toHaveLength(1)
	})

	it('porte la référence dans son titre', () => {
		expect(monter().get('[role="dialog"]').text()).toContain('Refuser CRM-8')
	})
})
