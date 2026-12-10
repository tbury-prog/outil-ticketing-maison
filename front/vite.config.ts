import { fileURLToPath, URL } from 'node:url'

import { defineConfig, loadEnv } from 'vite'
import vue from '@vitejs/plugin-vue'
import vueDevTools from 'vite-plugin-vue-devtools'

// En développement, Vite relaie /api, /sanctum et /docs vers l'API Laravel :
// le navigateur ne voit qu'une seule origine, ce qui simplifie les cookies de
// session et le jeton CSRF de Sanctum (mode SPA).
export default defineConfig(({ mode }) => {
	const env = loadEnv(mode, process.cwd(), '')
	const cibleApi = env.API_PROXY_CIBLE || 'http://localhost:8000'

	return {
		plugins: [vue(), vueDevTools()],
		resolve: {
			alias: {
				'@': fileURLToPath(new URL('./src', import.meta.url)),
			},
		},
		server: {
			port: 5173,
			strictPort: true,
			proxy: {
				'/api': { target: cibleApi, changeOrigin: false },
				'/sanctum': { target: cibleApi, changeOrigin: false },
				'/docs': { target: cibleApi, changeOrigin: false },
			},
			// En-têtes de sécurité (§ 14). La Content-Security-Policy complète est posée
			// par le serveur web de production (lot 6) : en dev, elle bloquerait le rechargement à chaud.
			headers: {
				'X-Frame-Options': 'DENY',
				'X-Content-Type-Options': 'nosniff',
				'Referrer-Policy': 'same-origin',
			},
		},
	}
})
