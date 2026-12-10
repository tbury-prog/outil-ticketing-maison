<script setup lang="ts">
// Badge du type d'un ticket, à la couleur choisie dans l'administration (§ 18.6).
import { computed } from 'vue'
import { useReferentielsStore } from '@/stores/referentiels'
import type { TypeTicket } from '@/types/api'

const props = defineProps<{ type: TypeTicket }>()

const referentiels = useReferentielsStore()
const definition = computed(() => referentiels.type(props.type))
</script>

<template>
	<span class="badge" :style="{ '--couleur': definition.couleur }">{{ definition.libelle }}</span>
</template>

<style scoped>
/* Fond clair et texte foncé tirés de la couleur du type (§ 12.0). */
.badge {
	display: inline-block;
	padding: 1px 8px;
	border-radius: 999px;
	background: color-mix(in srgb, var(--couleur) 14%, #fff);
	color: color-mix(in srgb, var(--couleur) 72%, #000);
	font-size: 12px;
	font-weight: 600;
	white-space: nowrap;
}
</style>
