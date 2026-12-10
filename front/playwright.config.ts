import { defineConfig, devices } from '@playwright/test'

/**
 * Tests de bout en bout du parcours de l'équipe (critère d'acceptation du lot 2).
 * Prérequis : l'API tourne (docker compose up) avec la base seedée, et les
 * variables E2E_EMAIL / E2E_MOT_DE_PASSE désignent un compte membre ou admin.
 */
export default defineConfig({
	testDir: './e2e',
	timeout: 60_000,
	// Une seule exécution à la fois : les tests partagent la base de dev, le serveur
	// PHP de développement ne traite qu'une requête à la fois, et la connexion est
	// limitée à 5 essais par minute.
	fullyParallel: false,
	workers: 1,
	retries: 0,
	reporter: 'list',
	use: {
		baseURL: process.env.E2E_URL ?? 'http://localhost:5173',
		trace: 'retain-on-failure',
		viewport: { width: 1440, height: 900 },
	},
	projects: [
		{
			name: 'chromium',
			use: { ...devices['Desktop Chrome'], viewport: { width: 1440, height: 900 } },
		},
	],
	webServer: process.env.E2E_URL
		? undefined
		: {
				command: 'npm run dev',
				url: 'http://localhost:5173',
				reuseExistingServer: true,
				timeout: 60_000,
			},
})
