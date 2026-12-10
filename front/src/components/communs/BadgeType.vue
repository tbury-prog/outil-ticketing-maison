<script setup lang="ts">
import { libelleType } from '@/domaine/referentiel'
import type { TypeTicket } from '@/types/api'

defineProps<{ type: TypeTicket }>()
</script>

<template>
	<span class="badge" :class="`badge-${type}`">{{ libelleType(type, true) }}</span>
</template>

<style scoped>
.badge {
	display: inline-block;
	padding: 1px 8px;
	border-radius: 999px;
	font-size: 12px;
	font-weight: 600;
	white-space: nowrap;
}
/* Couleurs du § 12.0 */
.badge-bug {
	background: #fee2e2;
	color: #991b1b;
}
.badge-amelioration {
	background: #dbeafe;
	color: #1e40af;
}
.badge-nouveaute {
	background: #dcfce7;
	color: #166534;
}
</style>
