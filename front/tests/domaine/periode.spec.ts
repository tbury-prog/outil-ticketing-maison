import { describe, expect, it } from 'vitest'
import { aujourdhui, bornesPeriode, libellePeriode, moisCourt } from '@/domaine/periode'

describe('périodes du tableau de bord', () => {
	it('prend la date du jour à Paris', () => {
		expect(aujourdhui(new Date('2026-12-31T23:30:00Z'))).toBe('2027-01-01')
	})

	it('calcule les N derniers mois, mois en cours compris', () => {
		expect(bornesPeriode('6m', '2026-12-10')).toEqual({ du: '2026-07-01', au: '2026-12-10' })
		expect(bornesPeriode('3m', '2026-02-15')).toEqual({ du: '2025-12-01', au: '2026-02-15' })
		expect(bornesPeriode('12m', '2026-12-10')).toEqual({ du: '2026-01-01', au: '2026-12-10' })
		expect(bornesPeriode('annee', '2026-03-04')).toEqual({ du: '2026-01-01', au: '2026-03-04' })
	})

	it('écrit la période comme la maquette', () => {
		expect(libellePeriode('2026-07-01', '2026-12-10')).toBe('Juillet → décembre 2026')
		expect(libellePeriode('2025-11-01', '2026-02-10')).toBe('Novembre 2025 → février 2026')
		expect(libellePeriode('2026-12-01', '2026-12-10')).toBe('Décembre 2026')
		expect(libellePeriode('2026-09-15', '2026-12-10')).toBe('Du 15/09/2026 au 10/12/2026')
	})

	it('abrège les mois de l’histogramme', () => {
		expect(moisCourt('2026-07')).toBe('Juil.')
		expect(moisCourt('2026-12', true)).toBe('Déc. 2026')
	})
})
