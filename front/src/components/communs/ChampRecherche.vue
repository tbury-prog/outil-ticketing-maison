<script setup lang="ts">
// Champ de recherche avec un délai (300 ms) avant d'émettre la valeur.
import { ref, watch } from 'vue'

const props = defineProps<{ modelValue: string; placeholder?: string; libelle?: string }>()
const emit = defineEmits<{ 'update:modelValue': [valeur: string] }>()

const valeur = ref(props.modelValue)
let minuteur: ReturnType<typeof setTimeout> | undefined

watch(
	() => props.modelValue,
	(v) => (valeur.value = v),
)

function saisir(): void {
	clearTimeout(minuteur)
	minuteur = setTimeout(() => emit('update:modelValue', valeur.value), 300)
}
</script>

<template>
	<label class="recherche">
		<span class="visuellement-cache">{{ libelle ?? 'Rechercher' }}</span>
		<svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true">
			<circle cx="7" cy="7" r="5" fill="none" stroke="currentColor" stroke-width="1.6" />
			<path
				d="M11 11l3.5 3.5"
				stroke="currentColor"
				stroke-width="1.6"
				stroke-linecap="round"
			/>
		</svg>
		<input
			v-model="valeur"
			type="search"
			class="champ"
			:placeholder="placeholder ?? 'Rechercher'"
			@input="saisir"
		/>
	</label>
</template>

<style scoped>
.recherche {
	position: relative;
	display: block;
	min-width: 230px;
}
.recherche svg {
	position: absolute;
	top: 50%;
	left: 12px;
	color: var(--texte-3);
	transform: translateY(-50%);
}
.recherche .champ {
	padding-left: 36px;
}
</style>
