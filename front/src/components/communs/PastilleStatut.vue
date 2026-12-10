<script setup lang="ts">
import { computed } from 'vue'
import { statut as definitionStatut } from '@/domaine/referentiel'
import type { StatutTicket } from '@/types/api'

const props = defineProps<{ statut: StatutTicket; sansLibelle?: boolean }>()
const definition = computed(() => definitionStatut(props.statut))
</script>

<template>
	<span class="statut">
		<span
			class="pastille"
			:style="{ background: definition.couleur }"
			aria-hidden="true"
		></span>
		<span v-if="!sansLibelle">{{ definition.libelle }}</span>
	</span>
</template>

<style scoped>
.statut {
	display: inline-flex;
	align-items: center;
	gap: 6px;
	white-space: nowrap;
}
.pastille {
	width: 8px;
	height: 8px;
	border-radius: 50%;
	flex-shrink: 0;
}
</style>
