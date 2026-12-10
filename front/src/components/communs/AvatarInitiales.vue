<script setup lang="ts">
// Avatar rond avec les initiales ; gris (et « — ») si personne (§ 12.1).
import { computed } from 'vue'

const props = defineProps<{ initiales?: string | null; nom?: string | null; taille?: number }>()

const PALETTE = ['#2563EB', '#7C3AED', '#0F766E', '#B45309', '#BE185D', '#4338CA']

const couleur = computed(() => {
	if (!props.initiales) return '#9CA3AF'
	const code = [...(props.nom ?? props.initiales)].reduce((s, c) => s + c.charCodeAt(0), 0)
	return PALETTE[code % PALETTE.length]
})
</script>

<template>
	<span
		class="avatar"
		:style="{ background: couleur, width: `${taille ?? 28}px`, height: `${taille ?? 28}px` }"
		:title="nom ?? 'Non assigné'"
	>
		<span aria-hidden="true">{{ initiales || '—' }}</span>
		<span class="visuellement-cache">{{ nom ?? 'Non assigné' }}</span>
	</span>
</template>

<style scoped>
.avatar {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	flex-shrink: 0;
	border-radius: 50%;
	color: #fff;
	font-size: 11px;
	font-weight: 700;
}
</style>
