// Enregistre un fichier reçu de l'API (export Excel) sur le poste de l'utilisateur.

export function enregistrerFichier(fichier: Blob, nom: string): void {
	const url = URL.createObjectURL(fichier)
	const lien = document.createElement('a')
	lien.href = url
	lien.download = nom
	document.body.append(lien)
	lien.click()
	lien.remove()
	// Laisse au navigateur le temps de démarrer le téléchargement.
	setTimeout(() => URL.revokeObjectURL(url), 1000)
}
