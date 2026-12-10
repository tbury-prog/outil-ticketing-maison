// Parcours complet « créer → déplacer → commenter → terminer » (§ 15, lot 2).
import { expect, test, type Locator, type Page } from '@playwright/test'

const email = process.env.E2E_EMAIL
const motDePasse = process.env.E2E_MOT_DE_PASSE

test.skip(!email || !motDePasse, 'Définir E2E_EMAIL et E2E_MOT_DE_PASSE pour lancer le parcours.')

async function seConnecter(page: Page): Promise<void> {
	await page.goto('/kanban')
	await page.getByLabel('E-mail').fill(email!)
	await page.getByLabel('Mot de passe').fill(motDePasse!)
	await page.getByRole('button', { name: 'Se connecter' }).click()
	await expect(page.getByRole('heading', { name: 'Kanban', level: 1 })).toBeVisible()
}

/** Glisser-déposer « humain » : SortableJS a besoin de plusieurs mouvements au-dessus de la cible. */
async function glisser(page: Page, source: Locator, cible: Locator): Promise<void> {
	await source.scrollIntoViewIfNeeded()
	const depart = await source.boundingBox()
	const arrivee = await cible.boundingBox()
	if (!depart || !arrivee) throw new Error("Carte ou colonne introuvable à l'écran")
	await page.mouse.move(depart.x + depart.width / 2, depart.y + depart.height / 2)
	await page.mouse.down()
	await page.mouse.move(depart.x + depart.width / 2 + 10, depart.y + depart.height / 2 + 10, {
		steps: 5,
	})
	// Point de dépôt dans la partie visible de la colonne : le haut de la liste peut
	// être sorti de l'écran après le défilement jusqu'à la carte.
	const hauteurEcran = page.viewportSize()?.height ?? 900
	const haut = Math.max(arrivee.y, 0)
	const bas = Math.min(arrivee.y + arrivee.height, hauteurEcran)
	const x = arrivee.x + arrivee.width / 2
	const y = haut + Math.min(40, (bas - haut) / 2)
	// Pas d'environ 15 px, comme une vraie souris : un saut trop grand laisse la
	// carte dans une colonne traversée (SortableJS ignore une cible en animation).
	const distance = Math.hypot(x - depart.x, y - depart.y)
	await page.mouse.move(x, y, { steps: Math.max(10, Math.ceil(distance / 15)) })
	await page.waitForTimeout(250)
	await page.mouse.move(x, y + 5, { steps: 5 })
	await page.mouse.up()
}

function colonne(page: Page, libelle: string) {
	return page.locator('section.colonne', {
		has: page.getByRole('heading', { name: libelle, level: 2 }),
	})
}

test('créer, déplacer, commenter puis terminer un ticket', async ({ page }) => {
	const titre = `Parcours E2E ${Date.now()}`
	await seConnecter(page)

	// 1. Créer
	await page.getByRole('button', { name: '+ Nouveau ticket' }).click()
	const fenetre = page.getByRole('dialog', { name: 'Nouveau ticket' })
	await fenetre.getByLabel('Titre').fill(titre)
	await fenetre.getByLabel('Application').selectOption({ label: 'CRM' })
	await fenetre.getByLabel('Amélioration').check()
	await fenetre
		.getByLabel('Description')
		.fill('Créé par le test de bout en bout.\nDeuxième ligne.')
	await fenetre.getByLabel('Estimation (heures, par 0,5)').fill('1,5')
	await fenetre.getByRole('button', { name: 'Créer le ticket' }).click()
	await expect(page.getByRole('status')).toContainText('créé')

	const carte = colonne(page, 'À faire').locator('a.carte', { hasText: titre })
	await expect(carte).toBeVisible()
	const reference = (await carte.locator('.reference').innerText()).trim()

	// 2. Déplacer de « À faire » vers « En cours » (glisser-déposer)
	await glisser(page, carte, colonne(page, 'En cours').locator('ul.cartes'))
	await expect(colonne(page, 'En cours').locator('a.carte', { hasText: titre })).toBeVisible()
	await page.reload()
	await expect(colonne(page, 'En cours').locator('a.carte', { hasText: titre })).toBeVisible()

	// 3. Ouvrir le détail et commenter (public)
	await colonne(page, 'En cours').locator('a.carte', { hasText: titre }).click()
	await expect(page.getByRole('heading', { level: 1 })).toContainText(titre)
	await expect(page.getByText('Deuxième ligne.')).toBeVisible()
	await page
		.getByLabel('Ajouter un commentaire')
		.fill('Pris en charge, livraison prévue cette semaine.')
	await page.getByRole('switch').click()
	await page.getByRole('button', { name: 'Envoyer' }).click()
	const commentaire = page.locator('.commentaire', { hasText: 'Pris en charge' })
	await expect(commentaire).toBeVisible()
	await expect(commentaire.getByText('Public')).toBeVisible()

	// 4. Terminer : « Passer en test » puis « Marquer comme fait »
	await page.getByRole('button', { name: 'Passer en test' }).click()
	await expect(page.getByLabel('Statut')).toHaveValue('en_test')
	await page.getByRole('button', { name: 'Marquer comme fait' }).click()
	await expect(page.getByLabel('Statut')).toHaveValue('fait')
	await expect(page.getByRole('button', { name: 'Rouvrir' })).toBeVisible()

	// L'historique retrace tout le parcours.
	const historique = page.locator('ol.historique')
	await expect(historique).toContainText('a créé le ticket')
	await expect(historique).toContainText('a changé le statut : À faire → En cours')
	await expect(historique).toContainText('a ajouté un commentaire public')
	await expect(historique).toContainText('a changé le statut : En test → Fait')

	// Le ticket apparaît dans la colonne « Fait » du Kanban.
	await page.getByRole('link', { name: 'Kanban' }).first().click()
	await expect(colonne(page, 'Fait').locator('a.carte', { hasText: reference })).toBeVisible()
})

test.describe('colonne Refusé', () => {
	// Les 6 colonnes tiennent à l'écran : le glisser-déposer ne dépend pas du défilement automatique.
	test.use({ viewport: { width: 2100, height: 900 } })

	test('déposer une carte dans « Refusé » demande un commentaire public, et Annuler la remet en place', async ({
		page,
	}) => {
		const titre = `Refus E2E ${Date.now()}`
		await seConnecter(page)

		await page.getByRole('button', { name: '+ Nouveau ticket' }).click()
		const fenetre = page.getByRole('dialog', { name: 'Nouveau ticket' })
		await fenetre.getByLabel('Titre').fill(titre)
		await fenetre.getByRole('button', { name: 'Créer le ticket' }).click()
		const carte = colonne(page, 'À faire').locator('a.carte', { hasText: titre })
		await expect(carte).toBeVisible()

		// Annuler : la carte revient dans « À faire ».
		await glisser(page, carte, colonne(page, 'Refusé').locator('ul.cartes'))
		const refus = page.getByRole('dialog', { name: /Refuser/ })
		await expect(refus).toBeVisible()
		await refus.getByRole('button', { name: 'Annuler' }).click()
		await expect(colonne(page, 'À faire').locator('a.carte', { hasText: titre })).toBeVisible()
		await expect(colonne(page, 'Refusé').locator('a.carte', { hasText: titre })).toHaveCount(0)

		// Confirmer avec un commentaire : la carte est refusée.
		await glisser(page, carte, colonne(page, 'Refusé').locator('ul.cartes'))
		await refus.getByRole('button', { name: 'Refuser le ticket' }).click()
		await expect(refus.getByText('Expliquez le refus au demandeur.')).toBeVisible()
		await refus.getByLabel(/Commentaire public/).fill("Doublon d'une demande existante.")
		await refus.getByRole('button', { name: 'Refuser le ticket' }).click()
		await expect(colonne(page, 'Refusé').locator('a.carte', { hasText: titre })).toBeVisible()
		await page.reload()
		await expect(colonne(page, 'Refusé').locator('a.carte', { hasText: titre })).toBeVisible()
	})
})

test.describe('poubelle', () => {
	test('glisser une carte dans la poubelle demande confirmation, et Annuler la remet en place', async ({
		page,
	}) => {
		const titre = `Poubelle E2E ${Date.now()}`
		await seConnecter(page)

		await page.getByRole('button', { name: '+ Nouveau ticket' }).click()
		const fenetre = page.getByRole('dialog', { name: 'Nouveau ticket' })
		await fenetre.getByLabel('Titre').fill(titre)
		await fenetre.getByRole('button', { name: 'Créer le ticket' }).click()
		const carte = colonne(page, 'À faire').locator('a.carte', { hasText: titre })
		await expect(carte).toBeVisible()
		const reference = (await carte.locator('.reference').innerText()).trim()

		// La poubelle n'apparaît que pendant le glisser-déposer.
		const poubelle = page.locator('.poubelle')
		await expect(poubelle).not.toHaveClass(/visible/)

		// Annuler : la carte revient dans « À faire ».
		await glisser(page, carte, poubelle)
		const confirmation = page.getByRole('dialog', { name: `Supprimer ${reference} ?` })
		await expect(confirmation).toBeVisible()
		await confirmation.getByRole('button', { name: 'Annuler' }).click()
		await expect(carte).toBeVisible()
		await expect(poubelle).not.toHaveClass(/visible/)

		// Confirmer : la carte disparaît, même après rechargement.
		await glisser(page, carte, poubelle)
		await confirmation.getByRole('button', { name: 'Supprimer' }).click()
		await expect(page.getByRole('status')).toContainText(`Ticket ${reference} supprimé.`)
		await expect(page.locator('a.carte', { hasText: titre })).toHaveCount(0)
		await page.reload()
		await expect(colonne(page, 'À faire').locator('a.carte').first()).toBeVisible()
		await expect(page.locator('a.carte', { hasText: titre })).toHaveCount(0)
	})
})
