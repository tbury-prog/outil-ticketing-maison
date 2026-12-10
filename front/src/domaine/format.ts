// Formats d'affichage en français. Les dates de l'API sont en UTC (ISO 8601) :
// elles sont affichées à l'heure de Paris.

const FUSEAU = 'Europe/Paris'

function parties(iso: string, options: Intl.DateTimeFormatOptions): Record<string, string> {
	const resultat: Record<string, string> = {}
	for (const partie of new Intl.DateTimeFormat('fr-FR', {
		timeZone: FUSEAU,
		...options,
	}).formatToParts(new Date(iso))) {
		resultat[partie.type] = partie.value
	}
	return resultat
}

/** 08/12/2026 */
export function date(iso: string | null): string {
	if (!iso) return '—'
	const p = parties(iso, { day: '2-digit', month: '2-digit', year: 'numeric' })
	return `${p.day}/${p.month}/${p.year}`
}

/** 27/11 09:05 (historique) */
export function dateHeureCourte(iso: string): string {
	const p = parties(iso, {
		day: '2-digit',
		month: '2-digit',
		hour: '2-digit',
		minute: '2-digit',
		hourCycle: 'h23',
	})
	return `${p.day}/${p.month} ${p.hour}:${p.minute}`
}

/** 19/11 à 10:12 (commentaires) */
export function dateHeureCommentaire(iso: string): string {
	const p = parties(iso, {
		day: '2-digit',
		month: '2-digit',
		hour: '2-digit',
		minute: '2-digit',
		hourCycle: 'h23',
	})
	return `${p.day}/${p.month} à ${p.hour}:${p.minute}`
}

/** 2,5 h — ou « à estimer » si vide. */
export function heures(valeur: number | null, vide = 'à estimer'): string {
	if (valeur === null || valeur === undefined) return vide
	return `${valeur.toLocaleString('fr-FR', { maximumFractionDigits: 1 })} h`
}

/** « Tom Bury » → « Tom B. » ; les noms d'une seule partie (« Tuteur », « Service CRM ») restent tels quels. */
export function nomCourt(nom: string | null | undefined): string {
	if (!nom) return '—'
	if (nom.startsWith('Service ')) return nom
	const morceaux = nom.trim().split(/\s+/)
	if (morceaux.length < 2) return nom
	return `${morceaux[0]} ${morceaux[morceaux.length - 1]!.charAt(0).toUpperCase()}.`
}

/** Initiales d'un nom quelconque (avatars des commentaires). */
export function initiales(nom: string): string {
	return nom
		.replace(/^Service\s+/, '')
		.split(/\s+/)
		.filter(Boolean)
		.slice(0, 2)
		.map((m) => m.charAt(0).toUpperCase())
		.join('')
}

/** Date du jour moins N jours, au format AAAA-MM-JJ (filtre termine_depuis). */
export function ilYA(jours: number, maintenant = new Date()): string {
	const d = new Date(maintenant.getTime() - jours * 24 * 3600 * 1000)
	return d.toISOString().slice(0, 10)
}
