import { describe, expect, it } from 'vitest'
import { mettreAJour } from '@/domaine/listes'

describe('mettreAJour', () => {
	it('met à jour l’élément affiché, même si la liste a été rechargée entre-temps', () => {
		const cliquee = { id: 2, actif: true }
		const rechargee = [
			{ id: 1, actif: true },
			{ id: 2, actif: true },
		]

		const element = mettreAJour(rechargee, { id: 2, actif: false })

		expect(element).toBe(rechargee[1])
		expect(rechargee[1]!.actif).toBe(false)
		expect(cliquee.actif).toBe(true)
	})

	it('ne fait rien si l’élément a disparu de la liste', () => {
		const liste = [{ id: 1, actif: true }]
		expect(mettreAJour(liste, { id: 5, actif: false })).toBeUndefined()
		expect(liste).toEqual([{ id: 1, actif: true }])
	})
})
