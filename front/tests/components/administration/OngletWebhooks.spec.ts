import { AxiosError } from 'axios'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import * as api from '@/api/administration'
import type {
	creerWebhook,
	livraisons,
	modifierWebhook,
	regenererSecret,
	renvoyerLivraison,
	services,
	supprimerWebhook,
	webhooks,
} from '@/api/administration'
import OngletWebhooks from '@/components/administration/OngletWebhooks.vue'
import type { Livraison, Webhook } from '@/types/api'

vi.mock('@/api/administration', () => ({
	webhooks: vi.fn<typeof webhooks>(),
	services: vi.fn<typeof services>(async () => [
		{
			id: 4,
			nom: 'CRM',
			source: 'crm',
			application_defaut: null,
			actif: true,
			nombre_jetons: 1,
			created_at: '2026-12-01T08:00:00Z',
		},
	]),
	creerWebhook: vi.fn<typeof creerWebhook>(),
	modifierWebhook: vi.fn<typeof modifierWebhook>(),
	supprimerWebhook: vi.fn<typeof supprimerWebhook>(async () => {}),
	regenererSecret: vi.fn<typeof regenererSecret>(async () => 'nouveau-secret'),
	livraisons: vi.fn<typeof livraisons>(),
	renvoyerLivraison: vi.fn<typeof renvoyerLivraison>(),
}))

function uneLivraison(valeurs: Partial<Livraison> = {}): Livraison {
	return {
		id: 30,
		evenement: 'ticket.cree',
		etat: 'echec',
		statut_http: 500,
		tentatives: 6,
		livre_le: null,
		derniere_erreur: 'HTTP 500 : erreur interne',
		payload: { evenement: 'ticket.cree', data: { reference: 'CRM-9' } },
		created_at: '2026-12-10T09:00:00Z',
		updated_at: '2026-12-10T09:00:00Z',
		...valeurs,
	}
}

function unWebhook(valeurs: Partial<Webhook> = {}): Webhook {
	return {
		id: 7,
		service: { id: 4, nom: 'CRM', source: 'crm' },
		url: 'https://crm.exemple.fr/hooks',
		evenements: ['ticket.statut_change'],
		actif: true,
		derniere_livraison: uneLivraison(),
		created_at: '2026-12-01T08:00:00Z',
		...valeurs,
	}
}

async function monter() {
	const onglet = mount(OngletWebhooks, { global: { stubs: { teleport: true } } })
	await flushPromises()
	return onglet
}

const bouton = (onglet: Awaited<ReturnType<typeof monter>>, texte: string) =>
	onglet.findAll('button').find((b) => b.text() === texte)!

describe('OngletWebhooks', () => {
	beforeEach(() => {
		setActivePinia(createPinia())
		vi.clearAllMocks()
		vi.mocked(api.webhooks).mockResolvedValue([unWebhook()])
		vi.spyOn(window, 'confirm').mockReturnValue(true)
	})
	afterEach(() => vi.restoreAllMocks())

	it('liste les webhooks avec leur service et l’état du dernier envoi', async () => {
		const onglet = await monter()
		const ligne = onglet.get('tbody tr').text()

		expect(ligne).toContain('https://crm.exemple.fr/hooks')
		expect(ligne).toContain('CRM')
		expect(ligne).toContain('ticket.statut_change')
		expect(ligne).toContain('Échec')
		expect(ligne).toContain('Actif')
	})

	it('crée un webhook et affiche son secret une seule fois', async () => {
		vi.mocked(api.creerWebhook).mockResolvedValue({ webhook: unWebhook(), secret: 'abc123' })
		const onglet = await monter()

		await bouton(onglet, '+ Nouveau webhook').trigger('click')
		await onglet.get('#w-url').setValue('https://erp.exemple.fr/hooks')
		await onglet.get('form').trigger('submit')
		await flushPromises()

		expect(api.creerWebhook).toHaveBeenCalledWith({
			url: 'https://erp.exemple.fr/hooks',
			evenements: ['ticket.statut_change', 'commentaire.public_ajoute'],
			service_id: null,
			actif: true,
		})
		expect(onglet.get<HTMLInputElement>('#valeur-secrete').element.value).toBe('abc123')
	})

	it('affiche l’erreur de validation sous l’URL', async () => {
		vi.mocked(api.creerWebhook).mockRejectedValue(
			new AxiosError('422', 'ERR_BAD_REQUEST', undefined, undefined, {
				status: 422,
				data: { message: 'x', errors: { url: ["L'URL doit être en https."] } },
			} as never),
		)
		const onglet = await monter()

		await bouton(onglet, '+ Nouveau webhook').trigger('click')
		await onglet.get('#w-url').setValue('http://erp.exemple.fr')
		await onglet.get('form').trigger('submit')
		await flushPromises()

		expect(onglet.text()).toContain("L'URL doit être en https.")
	})

	it('reprend les valeurs du webhook pour le modifier', async () => {
		vi.mocked(api.modifierWebhook).mockResolvedValue(unWebhook())
		const onglet = await monter()

		await bouton(onglet, 'Modifier').trigger('click')
		expect(onglet.get<HTMLInputElement>('#w-url').element.value).toBe(
			'https://crm.exemple.fr/hooks',
		)
		await onglet.get('form').trigger('submit')
		await flushPromises()

		expect(api.modifierWebhook).toHaveBeenCalledWith(7, {
			url: 'https://crm.exemple.fr/hooks',
			evenements: ['ticket.statut_change'],
			service_id: 4,
			actif: true,
		})
	})

	it('régénère le secret après confirmation', async () => {
		const onglet = await monter()
		await bouton(onglet, 'Nouveau secret').trigger('click')
		await flushPromises()

		expect(api.regenererSecret).toHaveBeenCalledWith(7)
		expect(onglet.get<HTMLInputElement>('#valeur-secrete').element.value).toBe('nouveau-secret')
	})

	it('ne supprime rien sans confirmation', async () => {
		vi.mocked(window.confirm).mockReturnValue(false)
		const onglet = await monter()
		await bouton(onglet, 'Supprimer').trigger('click')

		expect(api.supprimerWebhook).not.toHaveBeenCalled()
	})

	it('ouvre le journal et renvoie une livraison', async () => {
		vi.mocked(api.livraisons).mockResolvedValue({
			data: [uneLivraison()],
			meta: { page: 1, per_page: 20, total: 1 },
		})
		vi.mocked(api.renvoyerLivraison).mockResolvedValue(
			uneLivraison({ id: 31, etat: 'en_attente' }),
		)
		const onglet = await monter()

		await bouton(onglet, 'Journal').trigger('click')
		await flushPromises()
		const journal = onglet.get('section.journal')
		expect(journal.text()).toContain('HTTP 500 : erreur interne')
		expect(journal.get('pre').text()).toContain('"reference": "CRM-9"')

		await bouton(onglet, 'Renvoyer').trigger('click')
		await flushPromises()
		expect(api.renvoyerLivraison).toHaveBeenCalledWith(7, 30)
		expect(api.livraisons).toHaveBeenLastCalledWith(7, 1)
	})

	it('empêche de renvoyer quand le webhook est désactivé', async () => {
		vi.mocked(api.webhooks).mockResolvedValue([unWebhook({ actif: false })])
		vi.mocked(api.livraisons).mockResolvedValue({
			data: [uneLivraison()],
			meta: { page: 1, per_page: 20, total: 1 },
		})
		const onglet = await monter()
		await bouton(onglet, 'Journal').trigger('click')
		await flushPromises()

		expect(bouton(onglet, 'Renvoyer').attributes('disabled')).toBeDefined()
	})
})
