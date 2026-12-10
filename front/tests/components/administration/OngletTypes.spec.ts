import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import * as api from '@/api/administration'
import type { creerType, modifierType, supprimerType } from '@/api/administration'
import type { applications, categories, membres, types } from '@/api/referentiels'
import OngletTypes from '@/components/administration/OngletTypes.vue'
import { TYPES_DE_DEPART } from '../../fabriques'

vi.mock('@/api/administration', () => ({
	creerType: vi.fn<typeof creerType>(),
	modifierType: vi.fn<typeof modifierType>(),
	supprimerType: vi.fn<typeof supprimerType>(async () => {}),
}))
vi.mock('@/api/referentiels', () => ({
	applications: vi.fn<typeof applications>(async () => []),
	membres: vi.fn<typeof membres>(async () => []),
	types: vi.fn<typeof types>(async () => TYPES_DE_DEPART),
	categories: vi.fn<typeof categories>(async () => []),
}))

async function monter() {
	const onglet = mount(OngletTypes, { global: { stubs: { teleport: true } } })
	await flushPromises()
	return onglet
}

const bouton = (onglet: Awaited<ReturnType<typeof monter>>, texte: string) =>
	onglet.findAll('button').filter((b) => b.text() === texte)

describe('OngletTypes', () => {
	beforeEach(() => {
		setActivePinia(createPinia())
		vi.clearAllMocks()
		vi.spyOn(window, 'confirm').mockReturnValue(true)
	})
	afterEach(() => vi.restoreAllMocks())

	it('liste les types avec leur aperçu, leur code et leur couleur', async () => {
		const onglet = await monter()
		const lignes = onglet.findAll('tbody tr')

		expect(lignes).toHaveLength(3)
		expect(lignes[2]!.get('.apercu').text()).toBe('Nouvelle fonctionnalité')
		expect(lignes[2]!.text()).toContain('nouveaute')
		expect(lignes[2]!.get<HTMLInputElement>('input[type="color"]').element.value).toBe(
			'#059669',
		)
	})

	it('propose un code tiré du libellé, sans accents', async () => {
		vi.mocked(api.creerType).mockResolvedValue({
			...TYPES_DE_DEPART[0]!,
			code: 'question_metier',
		})
		const onglet = await monter()

		await bouton(onglet, '+ Nouveau type')[0]!.trigger('click')
		await onglet.get('#nt-libelle').setValue('Question métier')
		expect(onglet.get<HTMLInputElement>('#nt-code').element.value).toBe('question_metier')

		await onglet.get('form').trigger('submit')
		await flushPromises()
		expect(api.creerType).toHaveBeenCalledWith({
			libelle: 'Question métier',
			code: 'question_metier',
			couleur: '#6B7280',
			ordre: 4,
		})
	})

	it('garde le code saisi à la main même si le libellé change', async () => {
		const onglet = await monter()
		await bouton(onglet, '+ Nouveau type')[0]!.trigger('click')
		await onglet.get('#nt-code').setValue('q')
		await onglet.get('#nt-libelle').setValue('Question')

		expect(onglet.get<HTMLInputElement>('#nt-code').element.value).toBe('q')
	})

	it('change la couleur et désactive un type', async () => {
		vi.mocked(api.modifierType).mockResolvedValue(TYPES_DE_DEPART[0]!)
		const onglet = await monter()

		await onglet.get('#type-couleur-bug').setValue('#ff0000')
		await onglet.get('#type-couleur-bug').trigger('change')
		await bouton(onglet, 'Désactiver')[0]!.trigger('click')
		await flushPromises()

		expect(api.modifierType).toHaveBeenCalledWith('bug', { couleur: '#ff0000' })
		expect(api.modifierType).toHaveBeenCalledWith('bug', { active: false })
	})

	it('supprime un type après confirmation', async () => {
		const onglet = await monter()
		await bouton(onglet, 'Supprimer')[1]!.trigger('click')
		await flushPromises()

		expect(window.confirm).toHaveBeenCalled()
		expect(api.supprimerType).toHaveBeenCalledWith('amelioration')
	})
})
