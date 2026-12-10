// État du Kanban (§ 12.1) : une colonne par statut, filtres, et déplacement des
// cartes avec mise à jour optimiste et retour en arrière en cas d'erreur.
import { defineStore } from 'pinia'
import { computed, reactive, ref } from 'vue'
import * as api from '@/api/tickets'
import type { ParametresListe } from '@/api/tickets'
import { ilYA } from '@/domaine/format'
import { STATUTS } from '@/domaine/referentiel'
import type { PrioriteTicket, StatutTicket, Ticket, TypeTicket } from '@/types/api'

/** Les colonnes Fait et Refusé n'affichent par défaut que les 30 derniers jours. */
export const JOURS_FERMES = 30
const PAR_PAGE = 100
const PAGES_MAX = 20

export interface FiltresKanban {
	application: string | null
	type: TypeTicket | null
	assigne: number | 'aucun' | null
	priorite: PrioriteTicket | null
	q: string
}

type Colonnes = Record<StatutTicket, Ticket[]>

function colonnesVides(): Colonnes {
	return { a_trier: [], a_faire: [], en_cours: [], en_test: [], fait: [], refuse: [] }
}

/**
 * Position à envoyer à l'API pour une carte déposée à l'index `index` de
 * `colonne` (qui contient déjà la carte) : la position de la carte suivante, ou
 * celle de la précédente + 1 en bas de colonne, ou 0 dans une colonne vide.
 */
export function positionCible(colonne: Ticket[], index: number): number {
	const suivante = colonne[index + 1]
	if (suivante) return suivante.position
	const precedente = colonne[index - 1]
	if (precedente) return precedente.position + 1
	return 0
}

interface Instantane {
	colonnes: Colonnes
	valeurs: Map<Ticket, { statut: StatutTicket; position: number }>
	totaux: Record<StatutTicket, number>
	estimations: Record<StatutTicket, number>
}

export const useKanbanStore = defineStore('kanban', () => {
	const colonnes = reactive<Colonnes>(colonnesVides())
	const totaux = reactive<Record<StatutTicket, number>>({
		a_trier: 0,
		a_faire: 0,
		en_cours: 0,
		en_test: 0,
		fait: 0,
		refuse: 0,
	})
	const estimations = reactive<Record<StatutTicket, number>>({
		a_trier: 0,
		a_faire: 0,
		en_cours: 0,
		en_test: 0,
		fait: 0,
		refuse: 0,
	})
	const voirTout = reactive<Record<'fait' | 'refuse', boolean>>({ fait: false, refuse: false })
	const filtres = reactive<FiltresKanban>({
		application: null,
		type: null,
		assigne: null,
		priorite: null,
		q: '',
	})
	const chargement = ref(false)
	let instantane: Instantane | null = null
	let generation = 0

	const nombreTickets = computed(() => STATUTS.reduce((somme, s) => somme + totaux[s.code], 0))
	/** Somme des estimations des tickets ouverts (en-tête « X h estimées restantes »). */
	const heuresRestantes = computed(() =>
		STATUTS.filter((s) => !s.ferme).reduce((somme, s) => somme + estimations[s.code], 0),
	)

	function parametres(statut: StatutTicket): ParametresListe {
		const p: ParametresListe = { statut: [statut], sort: 'position', per_page: PAR_PAGE }
		if (filtres.application) p.application = [filtres.application]
		if (filtres.type) p.type = [filtres.type]
		if (filtres.priorite) p.priorite = [filtres.priorite]
		if (filtres.assigne !== null) p.assigne = filtres.assigne
		if (filtres.q.trim()) p.q = filtres.q.trim()
		if ((statut === 'fait' || statut === 'refuse') && !voirTout[statut]) {
			p.termine_depuis = ilYA(JOURS_FERMES)
		}
		return p
	}

	async function chargerColonne(statut: StatutTicket, gen: number): Promise<void> {
		const premiere = await api.lister({ ...parametres(statut), page: 1 })
		const tickets = [...premiere.data]
		const pages = Math.min(Math.ceil(premiere.meta.total / PAR_PAGE), PAGES_MAX)
		for (let page = 2; page <= pages; page++) {
			tickets.push(...(await api.lister({ ...parametres(statut), page })).data)
		}
		if (gen !== generation) return // une recherche plus récente a été lancée
		colonnes[statut] = tickets
		totaux[statut] = premiere.meta.total
		estimations[statut] = premiere.meta.estimation_heures
	}

	async function charger(): Promise<void> {
		const gen = ++generation
		chargement.value = true
		try {
			await Promise.all(STATUTS.map((s) => chargerColonne(s.code, gen)))
		} finally {
			if (gen === generation) chargement.value = false
		}
	}

	async function basculerVoirTout(statut: 'fait' | 'refuse'): Promise<void> {
		voirTout[statut] = !voirTout[statut]
		await chargerColonne(statut, generation)
	}

	/** À appeler au début d'un glisser-déposer, avant que les colonnes ne changent. */
	function memoriser(): void {
		const valeurs = new Map<Ticket, { statut: StatutTicket; position: number }>()
		const copie = colonnesVides()
		for (const s of STATUTS) {
			copie[s.code] = [...colonnes[s.code]]
			for (const t of colonnes[s.code])
				valeurs.set(t, { statut: t.statut, position: t.position })
		}
		instantane = {
			colonnes: copie,
			valeurs,
			totaux: { ...totaux },
			estimations: { ...estimations },
		}
	}

	/** Remet les colonnes dans l'état mémorisé (déplacement refusé ou annulé). */
	function annuler(): void {
		if (!instantane) return
		for (const s of STATUTS) colonnes[s.code] = instantane.colonnes[s.code]
		for (const [ticket, valeur] of instantane.valeurs) Object.assign(ticket, valeur)
		Object.assign(totaux, instantane.totaux)
		Object.assign(estimations, instantane.estimations)
		instantane = null
	}

	/**
	 * La carte `ticket` vient d'être déposée à l'index `index` de la colonne
	 * `statut` (le glisser-déposer a déjà modifié les colonnes). Met à jour les
	 * positions localement, puis appelle l'API ; annule tout en cas d'erreur.
	 */
	async function deplacer(
		ticket: Ticket,
		statut: StatutTicket,
		index: number,
		commentaireRefus?: string,
	): Promise<void> {
		const colonne = colonnes[statut]
		const position = positionCible(colonne, index)
		const ancienStatut = ticket.statut

		for (const autre of colonne) {
			if (autre !== ticket && autre.position >= position) autre.position++
		}
		ticket.position = position
		if (ancienStatut !== statut) {
			ticket.statut = statut
			totaux[ancienStatut]--
			totaux[statut]++
			estimations[ancienStatut] -= ticket.estimation_heures ?? 0
			estimations[statut] += ticket.estimation_heures ?? 0
		}

		try {
			const misAJour = await api.deplacer(
				ticket.reference,
				statut,
				position,
				commentaireRefus,
			)
			Object.assign(ticket, misAJour)
			instantane = null
		} catch (erreur) {
			annuler()
			throw erreur
		}
	}

	/**
	 * La carte `ticket` a été déposée dans la poubelle (le glisser-déposer l'a
	 * déjà retirée de sa colonne) et la suppression est confirmée : met à jour
	 * les compteurs, puis appelle l'API ; annule tout en cas d'erreur.
	 */
	async function supprimer(ticket: Ticket): Promise<void> {
		totaux[ticket.statut]--
		estimations[ticket.statut] -= ticket.estimation_heures ?? 0
		try {
			await api.supprimer(ticket.reference)
			instantane = null
		} catch (erreur) {
			annuler()
			throw erreur
		}
	}

	return {
		colonnes,
		totaux,
		estimations,
		voirTout,
		filtres,
		chargement,
		nombreTickets,
		heuresRestantes,
		charger,
		basculerVoirTout,
		memoriser,
		annuler,
		deplacer,
		supprimer,
	}
})
