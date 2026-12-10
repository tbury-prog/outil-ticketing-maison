import { fileURLToPath } from 'node:url'
import { mergeConfig, defineConfig, configDefaults } from 'vitest/config'
import viteConfig from './vite.config.ts'

export default defineConfig((env) =>
	mergeConfig(
		viteConfig(env),
		defineConfig({
			test: {
				environment: 'jsdom',
				// Les tests sont dans tests/, en miroir de src/ (convention du CRM).
				include: ['tests/**/*.spec.ts'],
				exclude: [...configDefaults.exclude, 'e2e/**'],
				root: fileURLToPath(new URL('./', import.meta.url)),
			},
		}),
	),
)
