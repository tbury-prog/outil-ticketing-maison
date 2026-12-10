import type { Utilisateur } from '@/types/api'
import { client, initialiserCsrf } from './client'

export async function moi(): Promise<Utilisateur> {
	const { data } = await client.get<{ data: Utilisateur }>('/auth/me')
	return data.data
}

export async function connexion(email: string, password: string): Promise<Utilisateur> {
	await initialiserCsrf()
	const { data } = await client.post<{ data: Utilisateur }>('/auth/login', { email, password })
	return data.data
}

export async function deconnexion(): Promise<void> {
	await client.post('/auth/logout')
}
