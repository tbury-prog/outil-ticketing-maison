import { globalIgnores } from 'eslint/config'
import { defineConfigWithVueTs, vueTsConfigs } from '@vue/eslint-config-typescript'
import pluginVue from 'eslint-plugin-vue'
import pluginVitest from '@vitest/eslint-plugin'
import pluginOxlint from 'eslint-plugin-oxlint'
import skipFormatting from 'eslint-config-prettier/flat'

export default defineConfigWithVueTs(
	{
		name: 'app/files-to-lint',
		files: ['**/*.{vue,ts,mts,tsx}'],
	},

	globalIgnores(['**/dist/**', '**/dist-ssr/**', '**/coverage/**']),

	...pluginVue.configs['flat/essential'],
	vueTsConfigs.recommended,

	{
		name: 'app/regles-projet',
		rules: {
			// Descriptions et commentaires sont du texte simple, toujours échappé (§ 14).
			'vue/no-v-html': 'error',
		},
	},

	{
		...pluginVitest.configs.recommended,
		files: ['tests/**/*'],
	},

	...pluginOxlint.buildFromOxlintConfigFile('.oxlintrc.json'),

	skipFormatting,
)
