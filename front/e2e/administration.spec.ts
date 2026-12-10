// Lot 4 : administration (§ 12.7). Les données créées sont désactivées ou
// supprimées à la fin de chaque test (comptes et services ne se suppriment pas).
import { expect, test, type Page } from '@playwright/test'

const email = process.env.E2E_EMAIL
const motDePasse = process.env.E2E_MOT_DE_PASSE
const captures = process.env.E2E_CAPTURES

test.skip(!email || !motDePasse, 'Définir E2E_EMAIL et E2E_MOT_DE_PASSE pour lancer le parcours.')

async function seConnecter(page: Page, url: string): Promise<void> {
	await page.goto(url)
	await page.getByLabel('E-mail').fill(email!)
	await page.getByLabel('Mot de passe').fill(motDePasse!)
	await page.getByRole('button', { name: 'Se connecter' }).click()
}

async function capturer(page: Page, nom: string): Promise<void> {
	if (captures) await page.screenshot({ path: `${captures}/${nom}.png`, fullPage: true })
}

test.beforeEach(({ page }) => {
	// Les actions sensibles demandent une confirmation (window.confirm).
	page.on('dialog', (dialogue) => void dialogue.accept())
})

test('créer un compte, voir son mot de passe une fois, puis le désactiver', async ({ page }) => {
	const suffixe = Date.now()
	await seConnecter(page, '/administration')
	await expect(page).toHaveURL(/\/administration\/utilisateurs$/)

	await page.getByRole('button', { name: '+ Nouveau compte' }).click()
	await page.getByLabel('Nom').fill(`E2E ${suffixe}`)
	await page.getByLabel('E-mail').fill(`e2e-${suffixe}@tickets.local`)
	await page.getByRole('button', { name: 'Créer le compte' }).click()

	const secret = page.locator('#valeur-secrete')
	await expect(secret).toHaveValue(/^[A-Za-z0-9]{16}$/)
	await capturer(page, 'admin-compte-cree')
	await page.getByRole('button', { name: /J'ai copié/ }).click()
	await expect(secret).toHaveCount(0)

	const ligne = page.getByRole('row', { name: new RegExp(`E2E ${suffixe}`) })
	await ligne.getByRole('button', { name: 'Désactiver' }).click()
	await expect(ligne).toContainText('Désactivé')
	await capturer(page, 'admin-utilisateurs')
})

test('créer un service et une clé d’API, puis la révoquer', async ({ page }) => {
	const source = `e2e${Date.now()}`
	await seConnecter(page, '/administration/services')

	await page.getByRole('button', { name: '+ Nouveau service' }).click()
	await page.getByLabel('Nom (ex. CRM)').fill(`Service ${source}`)
	await page.getByLabel(/Source/).fill(source)
	await page.getByRole('button', { name: 'Créer le service' }).click()

	const cles = page.locator('tr.cles')
	await expect(cles).toContainText(`Clés d'API de Service ${source}`)
	await cles.getByRole('button', { name: '+ Nouvelle clé' }).click()
	await page.getByLabel('Nom de la clé').fill('recette')
	await page.getByRole('button', { name: 'Créer la clé' }).click()

	await expect(page.locator('#valeur-secrete')).toHaveValue(/^\d+\|\w{20,}$/)
	await capturer(page, 'admin-cle-creee')
	await page.getByRole('button', { name: /J'ai copié/ }).click()

	await cles.getByRole('button', { name: 'Révoquer' }).click()
	await expect(cles).toContainText('Aucune clé')
	await capturer(page, 'admin-services')

	const ligne = page.getByRole('row', { name: new RegExp(`^Service ${source}`) })
	await ligne.getByRole('button', { name: 'Désactiver' }).click()
	await expect(ligne).toContainText('Désactivé')
})

test('créer un webhook, consulter son journal et le supprimer', async ({ page }) => {
	const url = `https://e2e-${Date.now()}.exemple.invalid/hooks`
	await seConnecter(page, '/administration/webhooks')

	await page.getByRole('button', { name: '+ Nouveau webhook' }).click()
	await page.getByLabel('URL appelée (POST)').fill(url)
	await page.getByLabel(/ticket\.cree/).check()
	await page.getByRole('button', { name: 'Enregistrer' }).click()

	await expect(page.locator('#valeur-secrete')).toHaveValue(/^[0-9a-f]{64}$/)
	await page.getByRole('button', { name: /J'ai copié/ }).click()

	const ligne = page.getByRole('row', { name: new RegExp(url.replace(/\./g, '\\.')) })
	await expect(ligne).toContainText('ticket.cree')
	await ligne.getByRole('button', { name: 'Journal' }).click()
	await expect(page.getByRole('heading', { name: 'Journal des livraisons' })).toBeVisible()
	await expect(page.locator('section.journal')).toContainText('Aucun envoi')
	await capturer(page, 'admin-webhooks')

	await ligne.getByRole('button', { name: 'Supprimer' }).click()
	await expect(ligne).toHaveCount(0)
})

test('ouvrir « Mon mot de passe » depuis la barre latérale', async ({ page }) => {
	await seConnecter(page, '/kanban')
	await page.getByRole('link', { name: 'Mon mot de passe' }).click()
	await expect(page.getByRole('heading', { name: 'Mon mot de passe', level: 1 })).toBeVisible()

	await page.getByLabel('Mot de passe actuel').fill('peu-importe-ici')
	await page.getByLabel('Nouveau mot de passe').fill('nouveau-mot-de-passe')
	await page.getByLabel('Confirmation').fill('autre-mot-de-passe-x')
	await page.getByRole('button', { name: 'Enregistrer' }).click()
	await expect(page.getByText('La confirmation ne correspond pas')).toBeVisible()
	await capturer(page, 'mon-mot-de-passe')
})

test('supprimer une catégorie et une application qui n’ont jamais servi', async ({ page }) => {
	const suffixe = String(Date.now()).slice(-6)
	const code = `E2E${suffixe}`
	await seConnecter(page, '/administration/referentiels')

	// Application et catégorie créées pour le test uniquement.
	await page.getByRole('button', { name: '+ Ajouter' }).click()
	await page.locator('#na-nom').fill(`Application ${code}`)
	await page.locator('#na-code').fill(code)
	await page.locator('#na-prefixe').fill(`Z${suffixe}`)
	await page.getByRole('button', { name: "Créer l'application" }).click()
	await expect(page.getByRole('heading', { name: `Application ${code}`, level: 2 })).toBeVisible()

	await page.getByRole('button', { name: '+ Catégorie' }).click()
	await page.locator('#nc-nom').fill('Catégorie E2E')
	await page.getByRole('dialog').locator('button[type="submit"]').click()
	const ligne = page
		.getByRole('row')
		.filter({ has: page.locator('input[value="Catégorie E2E"]') })
	await expect(ligne).toBeVisible()

	await ligne.getByRole('button', { name: 'Supprimer' }).click()
	await expect(ligne).toHaveCount(0)

	await page
		.locator('#titre-application + .actions')
		.getByRole('button', { name: 'Supprimer' })
		.click()
	await expect(page.getByRole('status')).toContainText(
		`Application Application ${code} supprimée.`,
	)
	await capturer(page, 'admin-referentiels-suppression')
	await expect(page.getByRole('button', { name: new RegExp(`Application ${code}`) })).toHaveCount(
		0,
	)
})

test('créer un type de ticket, le renommer puis le supprimer', async ({ page }) => {
	const libelle = `Question E2E ${String(Date.now()).slice(-6)}`
	await seConnecter(page, '/administration/types')
	await expect(page.getByRole('heading', { name: 'Types de ticket', level: 2 })).toBeVisible()

	await page.getByRole('button', { name: '+ Nouveau type' }).click()
	await page.locator('#nt-libelle').fill(libelle)
	const code = await page.locator('#nt-code').inputValue()
	expect(code).toMatch(/^question_e2e_\d{6}$/)
	await page.getByRole('button', { name: 'Créer le type' }).click()

	const ligne = page.getByRole('row').filter({ hasText: code })
	await expect(ligne.locator('.apercu')).toHaveText(libelle)
	await ligne.getByLabel(/Libellé du type/).fill(`${libelle} (renommé)`)
	await ligne.getByLabel(/Libellé du type/).press('Enter')
	await expect(ligne.locator('.apercu')).toHaveText(`${libelle} (renommé)`)
	await capturer(page, 'admin-types')

	await ligne.getByRole('button', { name: 'Supprimer' }).click()
	await expect(page.getByRole('row').filter({ hasText: code })).toHaveCount(0)
})
