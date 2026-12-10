import { describe, expect, it } from 'vitest'
import {
	date,
	dateHeureCommentaire,
	dateHeureCourte,
	heures,
	ilYA,
	initiales,
	nomCourt,
} from '@/domaine/format'

describe('formats', () => {
	it('affiche les dates à l’heure de Paris', () => {
		// 23 h 30 UTC le 7 décembre = 0 h 30 à Paris le 8.
		expect(date('2026-12-07T23:30:00Z')).toBe('08/12/2026')
		expect(date(null)).toBe('—')
		expect(dateHeureCourte('2026-11-27T08:05:00Z')).toBe('27/11 09:05')
		expect(dateHeureCommentaire('2026-07-19T08:12:00Z')).toBe('19/07 à 10:12')
	})

	it('affiche les heures à la française, ou « à estimer »', () => {
		expect(heures(2.5)).toBe('2,5 h')
		expect(heures(3)).toBe('3 h')
		expect(heures(null)).toBe('à estimer')
		expect(heures(null, '0 h')).toBe('0 h')
	})

	it('raccourcit les noms des personnes, pas ceux des services', () => {
		expect(nomCourt('Tom Bury')).toBe('Tom B.')
		expect(nomCourt('Jean de la Fontaine')).toBe('Jean F.')
		expect(nomCourt('Tuteur')).toBe('Tuteur')
		expect(nomCourt('Service CRM')).toBe('Service CRM')
		expect(nomCourt(null)).toBe('—')
	})

	it('calcule les initiales', () => {
		expect(initiales('Tom Bury')).toBe('TB')
		expect(initiales('Service CRM')).toBe('C')
		expect(initiales('jean pierre martin')).toBe('JP')
	})

	it('calcule la date d’il y a N jours (AAAA-MM-JJ)', () => {
		expect(ilYA(30, new Date('2026-12-10T12:00:00Z'))).toBe('2026-11-10')
	})
})
