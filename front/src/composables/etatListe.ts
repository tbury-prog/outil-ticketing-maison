// État de la liste (§ 12.2) : filtres, tri, page et colonnes visibles, conservés
// dans l'URL (pour partager un lien) et dans le localStorage (préférences).
import type { LocationQuery, LocationQueryRaw } from 'vue-router'
import type { ColonneExport, ParametresListe } from '@/api/tickets'
import { STATUTS, STATUTS_OUVERTS } from '@/domaine/referentiel'
import type { StatutTicket, TypeTicket } from '@/types/api'

export const CLE_STOCKAGE = 'tickets.liste'

export type Regroupement = 'aucun' | 'categorie' | 'application' | 'statut' | 'assigne'

/** Colonnes masquables (ID et Titre sont toujours visibles). */
export const COLONNES = [
	{ cle: 'application', libelle: 'Application' },
	{ cle: 'categorie', libelle: 'Catégorie' },
	{ cle: 'type', libelle: 'Type' },
	{ cle: 'priorite', libelle: 'Priorité' },
	{ cle: 'estimation', libelle: 'Estimation' },
	{ cle: 'statut', libelle: 'Statut' },
	{ cle: 'assigne', libelle: 'Assigné' },
	{ cle: 'demandeur', libelle: 'Demandeur' },
	{ cle: 'creation', libelle: 'Créé le' },
] as const

export type CleColonne = (typeof COLONNES)[number]['cle']

export interface EtatListe {
	q: string
	application: string | null
	/** « ouverts » (par défaut), « tous », ou une liste de statuts. */
	statut: 'ouverts' | 'tous' | StatutTicket[]
	type: TypeTicket | null
	grouper: Regroupement
	sort: string
	page: number
	masquees: CleColonne[]
}

export function etatParDefaut(): EtatListe {
	return {
		q: '',
		application: null,
		statut: 'ouverts',
		type: null,
		grouper: 'aucun',
		sort: '-created_at',
		page: 1,
		masquees: [],
	}
}

const CODES_STATUTS = STATUTS.map((s) => s.code) as string[]
const REGROUPEMENTS: Regroupement[] = ['aucun', 'categorie', 'application', 'statut', 'assigne']
const CLES_COLONNES = COLONNES.map((c) => c.cle) as string[]

function texte(valeur: unknown): string | null {
	const v = Array.isArray(valeur) ? valeur[0] : valeur
	return typeof v === 'string' && v !== '' ? v : null
}

function lireStatut(valeur: string | null): EtatListe['statut'] | null {
	if (valeur === null) return null
	if (valeur === 'ouverts' || valeur === 'tous') return valeur
	const codes = valeur.split(',').filter((c) => CODES_STATUTS.includes(c)) as StatutTicket[]
	return codes.length ? codes : null
}

/** Lit un état depuis la query de l'URL (valeurs inconnues ignorées). */
export function depuisQuery(query: LocationQuery, base: EtatListe): EtatListe {
	const etat = { ...base }
	const q = texte(query.q)
	if (q !== null) etat.q = q
	const application = texte(query.application)
	if (application !== null) etat.application = application
	const statut = lireStatut(texte(query.statut))
	if (statut !== null) etat.statut = statut
	const type = texte(query.type)
	// Code d'un type (la liste vient de l'API) : même format que côté serveur.
	if (type && /^[a-z0-9_]{1,30}$/.test(type)) etat.type = type as TypeTicket
	const grouper = texte(query.grouper)
	if (grouper && REGROUPEMENTS.includes(grouper as Regroupement))
		etat.grouper = grouper as Regroupement
	const sort = texte(query.sort)
	if (sort && /^-?[a-z_]+$/.test(sort)) etat.sort = sort
	const page = Number(texte(query.page))
	if (Number.isInteger(page) && page > 0) etat.page = page
	const masquees = texte(query.masquees)
	if (masquees !== null)
		etat.masquees = masquees.split(',').filter((c) => CLES_COLONNES.includes(c)) as CleColonne[]
	return etat
}

/** Query de l'URL : seulement ce qui diffère des valeurs par défaut. */
export function versQuery(etat: EtatListe): LocationQueryRaw {
	const defaut = etatParDefaut()
	const query: LocationQueryRaw = {}
	if (etat.q) query.q = etat.q
	if (etat.application) query.application = etat.application
	const statut = Array.isArray(etat.statut) ? etat.statut.join(',') : etat.statut
	if (statut !== defaut.statut) query.statut = statut
	if (etat.type) query.type = etat.type
	if (etat.grouper !== defaut.grouper) query.grouper = etat.grouper
	if (etat.sort !== defaut.sort) query.sort = etat.sort
	if (etat.page !== 1) query.page = String(etat.page)
	if (etat.masquees.length) query.masquees = etat.masquees.join(',')
	return query
}

/** Préférences enregistrées (tout sauf la recherche et la page). */
export function lirePreferences(): EtatListe {
	try {
		const brut = localStorage.getItem(CLE_STOCKAGE)
		if (!brut) return etatParDefaut()
		const prefs = JSON.parse(brut) as LocationQuery
		return { ...depuisQuery(prefs, etatParDefaut()), q: '', page: 1 }
	} catch {
		return etatParDefaut()
	}
}

export function enregistrerPreferences(etat: EtatListe): void {
	const { q: _q, page: _page, ...reste } = versQuery(etat)
	localStorage.setItem(CLE_STOCKAGE, JSON.stringify(reste))
}

/** Tri envoyé à l'API : le regroupement passe en premier pour que les groupes soient contigus. */
export function triApi(etat: EtatListe): string {
	return etat.grouper === 'aucun' ? etat.sort : `${etat.grouper},${etat.sort}`
}

/** Paramètres de GET /tickets (repris tels quels par l'export Excel au lot 3). */
export function parametresApi(etat: EtatListe, parPage: number): ParametresListe {
	const p: ParametresListe = { sort: triApi(etat), page: etat.page, per_page: parPage }
	if (etat.q.trim()) p.q = etat.q.trim()
	if (etat.application) p.application = [etat.application]
	if (etat.type) p.type = [etat.type]
	if (etat.statut === 'ouverts') p.statut = [...STATUTS_OUVERTS]
	else if (Array.isArray(etat.statut)) p.statut = etat.statut
	return p
}

/** Colonnes de l'export correspondant aux colonnes affichées dans la liste. */
const EXPORT_PAR_COLONNE: Record<CleColonne, ColonneExport[]> = {
	application: ['application'],
	// La liste affiche « Catégorie › Sous-catégorie » : l'export garde les deux colonnes du § 11.
	categorie: ['categorie', 'sous_categorie'],
	type: ['type'],
	priorite: ['priorite'],
	estimation: ['estimation'],
	statut: ['statut'],
	assigne: ['assigne'],
	demandeur: ['demandeur'],
	creation: ['creation'],
}

export function colonnesExport(etat: EtatListe): ColonneExport[] {
	return COLONNES.filter((c) => !etat.masquees.includes(c.cle)).flatMap(
		(c) => EXPORT_PAR_COLONNE[c.cle],
	)
}
