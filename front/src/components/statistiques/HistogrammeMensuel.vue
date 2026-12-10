<script setup lang="ts">
// Histogramme groupé « Créés et terminés par mois » (§ 12.4), avec Chart.js.
// Les valeurs sont écrites au-dessus des barres, comme sur la maquette ; un
// tableau caché reprend les mêmes chiffres pour les lecteurs d'écran.
import {
	BarElement,
	CategoryScale,
	Chart as ChartJS,
	LinearScale,
	Tooltip,
	type ChartData,
	type ChartOptions,
	type Plugin,
} from 'chart.js'
import { computed } from 'vue'
import { Bar } from 'vue-chartjs'
import { moisCourt } from '@/domaine/periode'
import { COULEURS_GRAPHIQUE } from '@/domaine/referentiel'
import type { Statistiques } from '@/types/api'

ChartJS.register(BarElement, CategoryScale, LinearScale, Tooltip)

const props = defineProps<{ mois: Statistiques['par_mois'] }>()

const plusieursAnnees = computed(() => new Set(props.mois.map((m) => m.mois.slice(0, 4))).size > 1)
const libelles = computed(() => props.mois.map((m) => moisCourt(m.mois, plusieursAnnees.value)))

const donnees = computed<ChartData<'bar'>>(() => ({
	labels: libelles.value,
	datasets: [
		{
			label: 'Créés',
			data: props.mois.map((m) => m.crees),
			backgroundColor: COULEURS_GRAPHIQUE.crees,
			borderRadius: 3,
			maxBarThickness: 24,
		},
		{
			label: 'Terminés',
			data: props.mois.map((m) => m.termines),
			backgroundColor: COULEURS_GRAPHIQUE.termines,
			borderRadius: 3,
			maxBarThickness: 24,
		},
	],
}))

const options: ChartOptions<'bar'> = {
	responsive: true,
	maintainAspectRatio: false,
	animation: false,
	layout: { padding: { top: 20 } },
	plugins: { legend: { display: false }, tooltip: { enabled: true } },
	scales: {
		x: {
			grid: { display: false },
			border: { color: '#E5E7EB' },
			ticks: { color: '#6B7280', font: { family: 'Inter', size: 12 } },
		},
		y: { display: false, beginAtZero: true, grace: '10%' },
	},
}

/** Écrit la valeur au-dessus de chaque barre non vide. */
const valeursAuDessus: Plugin<'bar'> = {
	id: 'valeursAuDessus',
	afterDatasetsDraw(graphique) {
		const { ctx } = graphique
		ctx.save()
		ctx.font = '11px Inter, system-ui, sans-serif'
		ctx.fillStyle = '#4B5563'
		ctx.textAlign = 'center'
		ctx.textBaseline = 'bottom'
		graphique.data.datasets.forEach((_jeu, index) => {
			graphique.getDatasetMeta(index).data.forEach((barre, position) => {
				const valeur = graphique.data.datasets[index]!.data[position]
				if (valeur) ctx.fillText(String(valeur), barre.x, barre.y - 4)
			})
		})
		ctx.restore()
	},
}
</script>

<template>
	<div class="histogramme">
		<div class="zone" aria-hidden="true">
			<Bar :data="donnees" :options="options" :plugins="[valeursAuDessus]" />
		</div>
		<table class="visuellement-cache">
			<caption>
				Tickets créés et terminés par mois
			</caption>
			<thead>
				<tr>
					<th scope="col">Mois</th>
					<th scope="col">Créés</th>
					<th scope="col">Terminés</th>
				</tr>
			</thead>
			<tbody>
				<tr v-for="(m, i) in mois" :key="m.mois">
					<th scope="row">{{ libelles[i] }}</th>
					<td>{{ m.crees }}</td>
					<td>{{ m.termines }}</td>
				</tr>
			</tbody>
		</table>
	</div>
</template>

<style scoped>
.zone {
	position: relative;
	height: 260px;
}
</style>
