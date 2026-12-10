import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import * as api from '@/api/administration'
import type {
	creerUtilisateur,
	modifierUtilisateur,
	reinitialiserMotDePasse,
	utilisateurs,
} from '@/api/administration'
import OngletUtilisateurs from '@/components/administration/OngletUtilisateurs.vue'
import { useSessionStore } from '@/stores/session'
import type { Utilisateur } from '@/types/api'

vi.mock('@/api/administration', () => ({
	utilisateurs: vi.fn<typeof utilisateurs>(),
	creerUtilisateur: vi.fn<typeof creerUtilisateur>(),
	modifierUtilisateur: vi.fn<typeof modifierUtilisateur>(),
	reinitialiserMotDePasse: vi.fn<typeof reinitialiserMotDePasse>(async () => 'genere-1234567'),
}))

const moi: Utilisateur = {
	id: 1,
	nom: 'Tom',
	initiales: 'TO',
	email: 'tom@tickets.local',
	role: 'admin',
	actif: true,
}
const lea: Utilisateur = {
	id: 2,
	nom: 'Léa',
	initiales: 'LE',
	email: 'lea@tickets.local',
	role: 'membre',
	actif: true,
}

async function monter() {
	const onglet = mount(OngletUtilisateurs, { global: { stubs: { teleport: true } } })
	await flushPromises()
	return onglet
}

const bouton = (onglet: Awaited<ReturnType<typeof monter>>, texte: string) =>
	onglet.findAll('button').find((b) => b.text() === texte)!

describe('OngletUtilisateurs', () => {
	beforeEach(() => {
		setActivePinia(createPinia())
		useSessionStore().utilisateur = moi
		vi.clearAllMocks()
		vi.mocked(api.utilisateurs).mockResolvedValue([{ ...moi }, { ...lea }])
		vi.spyOn(window, 'confirm').mockReturnValue(true)
	})
	afterEach(() => vi.restoreAllMocks())

	it('protège son propre compte : ni rôle ni désactivation', async () => {
		const onglet = await monter()
		const [maLigne] = onglet.findAll('tbody tr')

		expect(maLigne!.get('select').attributes('disabled')).toBeDefined()
		expect(maLigne!.text()).toContain('Vous')
		expect(maLigne!.text()).not.toContain('Désactiver')
	})

	it('crée un compte et affiche le mot de passe généré une seule fois', async () => {
		vi.mocked(api.creerUtilisateur).mockResolvedValue({
			utilisateur: { ...lea, id: 3, nom: 'Max' },
			motDePasse: 'Ab12Cd34Ef56Gh78',
		})
		const onglet = await monter()

		await bouton(onglet, '+ Nouveau compte').trigger('click')
		await onglet.get('#u-nom').setValue('Max')
		await onglet.get('#u-email').setValue('max@tickets.local')
		await onglet.get('form').trigger('submit')
		await flushPromises()

		expect(api.creerUtilisateur).toHaveBeenCalledWith({
			nom: 'Max',
			email: 'max@tickets.local',
			role: 'membre',
		})
		expect(onglet.get<HTMLInputElement>('#valeur-secrete').element.value).toBe(
			'Ab12Cd34Ef56Gh78',
		)
	})

	it('change le rôle d’un collègue', async () => {
		vi.mocked(api.modifierUtilisateur).mockResolvedValue({ ...lea, role: 'lecteur' })
		const onglet = await monter()
		await onglet.get('#role-2').setValue('lecteur')
		await flushPromises()

		expect(api.modifierUtilisateur).toHaveBeenCalledWith(2, { role: 'lecteur' })
	})

	it('réinitialise un mot de passe après confirmation', async () => {
		const onglet = await monter()
		await bouton(onglet, 'Nouveau mot de passe').trigger('click')
		await flushPromises()

		expect(api.reinitialiserMotDePasse).toHaveBeenCalledWith(2)
		expect(onglet.get<HTMLInputElement>('#valeur-secrete').element.value).toBe('genere-1234567')
	})

	it('désactive un compte', async () => {
		vi.mocked(api.modifierUtilisateur).mockResolvedValue({ ...lea, actif: false })
		const onglet = await monter()
		await bouton(onglet, 'Désactiver').trigger('click')
		await flushPromises()

		expect(api.modifierUtilisateur).toHaveBeenCalledWith(2, { actif: false })
		expect(onglet.text()).toContain('Réactiver')
	})
})
