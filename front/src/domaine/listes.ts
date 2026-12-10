/**
 * Reporte la réponse de l'API sur l'élément de même id dans la liste affichée.
 * La liste a pu être rechargée pendant la requête : l'objet cliqué n'est alors
 * plus celui qui est affiché, d'où la recherche par id plutôt qu'une mise à
 * jour de l'objet d'origine.
 */
export function mettreAJour<T extends { id: number }>(liste: T[], maj: T): T | undefined {
	const element = liste.find((e) => e.id === maj.id)
	if (element) Object.assign(element, maj)
	return element
}
