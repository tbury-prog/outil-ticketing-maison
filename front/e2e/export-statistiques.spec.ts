// Lot 3 : export Excel depuis la liste et tableau de bord des statistiques.
import { expect, test, type Page } from '@playwright/test'

const email = process.env.E2E_EMAIL
const motDePasse = process.env.E2E_MOT_DE_PASSE

test.skip(!email || !motDePasse, 'Définir E2E_EMAIL et E2E_MOT_DE_PASSE pour lancer le parcours.')

async function seConnecter(page: Page, url: string): Promise<void> {
	await page.goto(url)
	await page.getByLabel('E-mail').fill(email!)
	await page.getByLabel('Mot de passe').fill(motDePasse!)
	await page.getByRole('button', { name: 'Se connecter' }).click()
}

test('exporter la liste filtrée en Excel', async ({ page }) => {
	await seConnecter(page, '/liste?type=bug&masquees=demandeur')
	await expect(page.getByRole('heading', { level: 1 })).toBeVisible()

	const [requete, telechargement] = await Promise.all([
		page.waitForRequest((r) => r.url().includes('/api/v1/export.xlsx')),
		page.waitForEvent('download'),
		page.getByRole('button', { name: 'Exporter Excel' }).click(),
	])

	expect(telechargement.suggestedFilename()).toMatch(/^tickets_\d{4}-\d{2}-\d{2}\.xlsx$/)
	const parametres = new URL(requete.url()).searchParams
	expect(parametres.getAll('type[]')).toEqual(['bug'])
	// Colonnes affichées : tout sauf « Demandeur », masqué.
	expect(parametres.get('colonnes')).toBe(
		'application,categorie,sous_categorie,type,priorite,estimation,statut,assigne,creation',
	)
})

test('afficher le tableau de bord et changer de période', async ({ page }) => {
	await seConnecter(page, '/statistiques')
	await expect(page.getByRole('heading', { name: 'Statistiques', level: 1 })).toBeVisible()
	await expect(page.locator('.tuile')).toHaveCount(4)
	await expect(
		page.getByRole('heading', { name: 'Tickets créés et terminés par mois' }),
	).toBeVisible()
	await expect(page.locator('.histogramme canvas')).toBeVisible()

	await page.getByLabel('Période', { exact: true }).selectOption('3m')
	await expect(page).toHaveURL(/periode=3m/)
	await expect(page.locator('.histogramme tbody tr')).toHaveCount(3)
})
