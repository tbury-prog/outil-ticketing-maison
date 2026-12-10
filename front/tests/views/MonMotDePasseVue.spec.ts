import { flushPromises, mount } from '@vue/test-utils'
import { AxiosError } from 'axios'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import * as api from '@/api/administration'
import type { changerMonMotDePasse } from '@/api/administration'
import MonMotDePasseVue from '@/views/MonMotDePasseVue.vue'

vi.mock('@/api/administration', () => ({
	changerMonMotDePasse: vi.fn<typeof changerMonMotDePasse>(),
}))

async function remplir(actuel: string, nouveau: string, confirmation: string) {
	const vue = mount(MonMotDePasseVue)
	await vue.get('#mdp-actuel').setValue(actuel)
	await vue.get('#mdp-nouveau').setValue(nouveau)
	await vue.get('#mdp-confirmation').setValue(confirmation)
	await vue.get('form').trigger('submit')
	await flushPromises()
	return vue
}

describe('MonMotDePasseVue', () => {
	beforeEach(() => {
		setActivePinia(createPinia())
		vi.clearAllMocks()
	})

	it('envoie l’ancien et le nouveau mot de passe, puis vide le formulaire', async () => {
		vi.mocked(api.changerMonMotDePasse).mockResolvedValue()
		const vue = await remplir(
			'ancien-mot-de-passe',
			'nouveau-mot-de-passe',
			'nouveau-mot-de-passe',
		)

		expect(api.changerMonMotDePasse).toHaveBeenCalledWith(
			'ancien-mot-de-passe',
			'nouveau-mot-de-passe',
			'nouveau-mot-de-passe',
		)
		expect(vue.get<HTMLInputElement>('#mdp-actuel').element.value).toBe('')
	})

	it('refuse une confirmation différente sans appeler l’API', async () => {
		const vue = await remplir(
			'ancien-mot-de-passe',
			'nouveau-mot-de-passe',
			'autre-mot-de-passe',
		)

		expect(api.changerMonMotDePasse).not.toHaveBeenCalled()
		expect(vue.text()).toContain('La confirmation ne correspond pas')
	})

	it('affiche l’erreur de l’API sous le mot de passe actuel', async () => {
		vi.mocked(api.changerMonMotDePasse).mockRejectedValue(
			new AxiosError('422', 'ERR_BAD_REQUEST', undefined, undefined, {
				status: 422,
				data: {
					message: 'x',
					errors: { mot_de_passe_actuel: ['Mot de passe incorrect.'] },
				},
			} as never),
		)
		const vue = await remplir(
			'faux-mot-de-passe',
			'nouveau-mot-de-passe',
			'nouveau-mot-de-passe',
		)

		expect(vue.text()).toContain('Mot de passe incorrect.')
	})
})
