// CLAUDE.md : jamais de v-html (le texte des tickets vient des services et des demandeurs).
import { describe, expect, it } from 'vitest'

const sources = import.meta.glob<string>('/src/**/*.vue', {
	query: '?raw',
	import: 'default',
	eager: true,
})

describe('sécurité du rendu', () => {
	it('trouve bien les composants', () => {
		expect(Object.keys(sources).length).toBeGreaterThan(10)
	})

	it.each(Object.entries(sources))('%s n’utilise ni v-html ni innerHTML', (_fichier, source) => {
		expect(source).not.toMatch(/\sv-html\s*=|\.innerHTML\b/)
	})
})
