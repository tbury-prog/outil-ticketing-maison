import { AxiosError, AxiosHeaders } from 'axios'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { client, messageErreur } from '@/api/client'
import { exporter } from '@/api/tickets'

describe('export Excel', () => {
	beforeEach(() => vi.restoreAllMocks())

	it('envoie les filtres sans la pagination, avec les colonnes', async () => {
		const get = vi.spyOn(client, 'get').mockResolvedValue({
			data: new Blob(['xlsx']),
			headers: { 'content-disposition': 'attachment; filename=tickets_2026-12-10.xlsx' },
		})

		const resultat = await exporter(
			{ statut: ['a_faire'], sort: '-created_at', page: 3, per_page: 50, q: '' },
			['statut', 'estimation'],
		)

		expect(get).toHaveBeenCalledWith('/export.xlsx', {
			params: { statut: ['a_faire'], sort: '-created_at', colonnes: 'statut,estimation' },
			responseType: 'blob',
		})
		expect(resultat.nom).toBe('tickets_2026-12-10.xlsx')
	})

	it('rend lisible une erreur reçue sous forme de fichier', async () => {
		const reponse = {
			status: 422,
			statusText: '',
			headers: {},
			config: { headers: new AxiosHeaders() },
			data: new Blob([
				JSON.stringify({ message: 'Données invalides', errors: { q: ['Trop long.'] } }),
			]),
		}
		vi.spyOn(client, 'get').mockRejectedValue(
			new AxiosError('422', 'ERR_BAD_REQUEST', undefined, undefined, reponse),
		)

		const erreur = await exporter({}, []).catch((e: unknown) => e)

		expect(messageErreur(erreur)).toBe('Trop long.')
	})
})
