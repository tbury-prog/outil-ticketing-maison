import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'
import FenetreSecret from '@/components/administration/FenetreSecret.vue'

function monter() {
	return mount(FenetreSecret, {
		props: {
			titre: 'Clé créée',
			libelle: "Clé d'API",
			valeur: '3|abcdef',
			consigne: 'Mettez-la dans le .env.',
		},
		global: { stubs: { teleport: true } },
	})
}

describe('FenetreSecret', () => {
	afterEach(() => vi.unstubAllGlobals())

	it('affiche la valeur en lecture seule, avec l’avertissement « une seule fois »', () => {
		const fenetre = monter()
		const champ = fenetre.get<HTMLInputElement>('#valeur-secrete')

		expect(champ.element.value).toBe('3|abcdef')
		expect(champ.attributes('readonly')).toBeDefined()
		expect(fenetre.text()).toContain('il ne sera plus jamais affiché')
		expect(fenetre.text()).toContain('Mettez-la dans le .env.')
	})

	it('copie la valeur dans le presse-papiers', async () => {
		const writeText = vi.fn<(texte: string) => Promise<void>>(async () => {})
		vi.stubGlobal('navigator', { clipboard: { writeText } })
		const fenetre = monter()

		await fenetre
			.findAll('button')
			.find((b) => b.text() === 'Copier')!
			.trigger('click')
		await flushPromises()

		expect(writeText).toHaveBeenCalledWith('3|abcdef')
		expect(fenetre.text()).toContain('Copié')
	})

	it('se ferme quand la valeur a été copiée', async () => {
		const fenetre = monter()
		await fenetre
			.findAll('button')
			.find((b) => b.text().includes("J'ai copié"))!
			.trigger('click')

		expect(fenetre.emitted('fermer')).toHaveLength(1)
	})
})
