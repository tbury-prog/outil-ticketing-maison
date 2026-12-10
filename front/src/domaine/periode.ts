// Périodes du tableau de bord (§ 12.4) : par défaut les 6 derniers mois, mois en
// cours compris. Les dates sont des chaînes AAAA-MM-JJ, au calendrier de Paris.

export type ChoixPeriode = '3m' | '6m' | '12m' | 'annee' | 'perso'

export const CHOIX_PERIODES: readonly { code: ChoixPeriode; libelle: string }[] = [
	{ code: '3m', libelle: '3 derniers mois' },
	{ code: '6m', libelle: '6 derniers mois' },
	{ code: '12m', libelle: '12 derniers mois' },
	{ code: 'annee', libelle: 'Année en cours' },
	{ code: 'perso', libelle: 'Personnalisée' },
]

const MOIS = [
	'janvier',
	'février',
	'mars',
	'avril',
	'mai',
	'juin',
	'juillet',
	'août',
	'septembre',
	'octobre',
	'novembre',
	'décembre',
]
const MOIS_COURTS = [
	'Janv.',
	'Févr.',
	'Mars',
	'Avr.',
	'Mai',
	'Juin',
	'Juil.',
	'Août',
	'Sept.',
	'Oct.',
	'Nov.',
	'Déc.',
]

const deuxChiffres = (n: number) => String(n).padStart(2, '0')

/** Date du jour à Paris, AAAA-MM-JJ. */
export function aujourdhui(maintenant = new Date()): string {
	return new Intl.DateTimeFormat('en-CA', { timeZone: 'Europe/Paris' }).format(maintenant)
}

/** Bornes d'une période prédéfinie (la période personnalisée garde ses dates). */
export function bornesPeriode(
	choix: Exclude<ChoixPeriode, 'perso'>,
	jour: string = aujourdhui(),
): { du: string; au: string } {
	const [annee, mois] = jour.split('-').map(Number) as [number, number]
	if (choix === 'annee') return { du: `${annee}-01-01`, au: jour }
	const nombre = { '3m': 3, '6m': 6, '12m': 12 }[choix]
	const index = annee * 12 + (mois - 1) - (nombre - 1)
	return { du: `${Math.floor(index / 12)}-${deuxChiffres((index % 12) + 1)}-01`, au: jour }
}

/** « Juillet → décembre 2026 », « Novembre 2025 → février 2026 », ou des dates précises. */
export function libellePeriode(du: string, au: string): string {
	const [a1, m1, j1] = du.split('-').map(Number) as [number, number, number]
	const [a2, m2] = au.split('-').map(Number) as [number, number]
	if (j1 !== 1)
		return `Du ${du.split('-').reverse().join('/')} au ${au.split('-').reverse().join('/')}`
	const debut = MOIS[m1 - 1]!
	const fin = `${MOIS[m2 - 1]} ${a2}`
	const majuscule = (texte: string) => texte.charAt(0).toUpperCase() + texte.slice(1)
	if (a1 === a2 && m1 === m2) return majuscule(fin)
	return a1 === a2 ? `${majuscule(debut)} → ${fin}` : `${majuscule(debut)} ${a1} → ${fin}`
}

/** « 2026-07 » → « Juil. » ; avec l'année si la période couvre plusieurs années. */
export function moisCourt(mois: string, avecAnnee = false): string {
	const [annee, numero] = mois.split('-').map(Number) as [number, number]
	const libelle = MOIS_COURTS[numero - 1]!
	return avecAnnee ? `${libelle} ${annee}` : libelle
}
