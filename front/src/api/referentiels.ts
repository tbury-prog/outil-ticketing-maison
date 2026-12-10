import type { Application, Categorie, Membre } from '@/types/api'
import { client } from './client'

export async function applications(): Promise<Application[]> {
	const { data } = await client.get<{ data: Application[] }>('/applications')
	return data.data
}

/** Catégories d'une application, en arbre (catégories et sous-catégories). */
export async function categories(application: string): Promise<Categorie[]> {
	const { data } = await client.get<{ data: Categorie[] }>('/categories', {
		params: { application },
	})
	return data.data
}

export async function membres(): Promise<Membre[]> {
	const { data } = await client.get<{ data: Membre[] }>('/utilisateurs')
	return data.data
}
