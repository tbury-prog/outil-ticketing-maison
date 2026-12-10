import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it } from 'vitest'
import { useSessionStore } from '@/stores/session'
import type { Role } from '@/types/api'

describe('store de session', () => {
	beforeEach(() => setActivePinia(createPinia()))

	function connecte(role: Role) {
		const session = useSessionStore()
		session.utilisateur = {
			id: 1,
			nom: 'Tom Bury',
			initiales: 'TB',
			email: 'tom@tickets.local',
			role,
			actif: true,
		}
		return session
	}

	it('donne au lecteur un accès en lecture seule (§ 12.3)', () => {
		const session = connecte('lecteur')
		expect(session.peutModifier).toBe(false)
		expect(session.estAdmin).toBe(false)
	})

	it('laisse le membre modifier, sans l’administration', () => {
		const session = connecte('membre')
		expect(session.peutModifier).toBe(true)
		expect(session.estAdmin).toBe(false)
	})

	it('reconnaît l’administrateur', () => {
		expect(connecte('admin').estAdmin).toBe(true)
	})

	it('ne permet rien sans utilisateur', () => {
		const session = useSessionStore()
		expect(session.connecte).toBe(false)
		expect(session.peutModifier).toBe(false)
	})
})
