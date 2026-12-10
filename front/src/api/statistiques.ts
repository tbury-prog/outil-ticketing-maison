import type { Statistiques } from '@/types/api'
import { client } from './client'

export interface ParametresStatistiques {
	du: string
	au: string
	application?: string | null
}

export async function lire(parametres: ParametresStatistiques): Promise<Statistiques> {
	const { data } = await client.get<{ data: Statistiques }>('/stats', {
		params: {
			du: parametres.du,
			au: parametres.au,
			application: parametres.application || undefined,
		},
	})
	return data.data
}
