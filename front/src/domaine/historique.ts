// Phrases de l'historique d'un ticket (§ 12.3), par exemple
// « Tom B. a changé le statut : À faire → En cours ».
import type { DefinitionType, LigneHistorique, PrioriteTicket, StatutTicket } from '@/types/api'
import { heures, nomCourt } from './format'
import { libellePriorite, statut } from './referentiel'

const NOMS_CHAMPS: Record<string, string> = {
	titre: 'le titre',
	description: 'la description',
	type: 'le type',
	priorite: 'la priorité',
	statut: 'le statut',
	application: "l'application",
	categorie: 'la catégorie',
}

function valeurLisible(champ: string, valeur: string | null, types: DefinitionType[]): string {
	if (valeur === null || valeur === '') return '—'
	switch (champ) {
		case 'statut':
			return statut(valeur as StatutTicket).libelle
		case 'type':
			return types.find((t) => t.code === valeur)?.libelle ?? valeur
		case 'priorite':
			return libellePriorite(valeur as PrioriteTicket)
		default:
			return valeur
	}
}

/**
 * Texte de la ligne, sans l'auteur ni la date : « a changé le statut : À faire → En cours ».
 * `types` donne les libellés des types de ticket (l'historique garde leur code).
 */
export function phraseHistorique(ligne: LigneHistorique, types: DefinitionType[] = []): string {
	const { action, champ, ancienne_valeur: avant, nouvelle_valeur: apres } = ligne

	switch (action) {
		case 'creation':
			return 'a créé le ticket'
		case 'suppression':
			return 'a supprimé le ticket'
		case 'commentaire':
			return apres === 'publique'
				? 'a ajouté un commentaire public'
				: 'a ajouté un commentaire'
		case 'suppression_commentaire':
			return 'a supprimé un commentaire'
	}

	if (action !== 'modification' || !champ) return action

	if (champ === 'estimation_heures') {
		if (avant === null) return `a estimé le ticket à ${heures(Number(apres))}`
		if (apres === null) return "a retiré l'estimation"
		return `a changé l'estimation : ${heures(Number(avant))} → ${heures(Number(apres))}`
	}
	if (champ === 'assigne') {
		if (apres === null) return `a retiré l'assignation (${nomCourt(avant)})`
		return `a assigné le ticket à ${nomCourt(apres)}`
	}
	if (champ === 'titre' || champ === 'description') {
		return `a modifié ${NOMS_CHAMPS[champ]}`
	}

	const nom = NOMS_CHAMPS[champ] ?? champ
	return `a changé ${nom} : ${valeurLisible(champ, avant, types)} → ${valeurLisible(champ, apres, types)}`
}
