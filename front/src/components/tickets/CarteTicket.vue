<script setup lang="ts">
// Carte du Kanban (§ 12.1) : référence et type, titre, « Application › Catégorie »,
// puis « Priorité · Estimation » et l'avatar de l'assigné. Un clic ouvre le détail.
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import AvatarInitiales from '@/components/communs/AvatarInitiales.vue'
import BadgeType from '@/components/communs/BadgeType.vue'
import { heures } from '@/domaine/format'
import { libellePriorite } from '@/domaine/referentiel'
import type { Ticket } from '@/types/api'

const props = defineProps<{ ticket: Ticket }>()

const chemin = computed(() => {
	const categorie = props.ticket.categorie
	const morceaux = [props.ticket.application.nom]
	if (categorie)
		morceaux.push(
			categorie.parent ? `${categorie.parent.nom} › ${categorie.nom}` : categorie.nom,
		)
	return morceaux.join(' › ')
})
</script>

<template>
	<RouterLink
		:to="{ name: 'ticket', params: { reference: ticket.reference } }"
		class="carte"
		draggable="false"
	>
		<div class="ligne">
			<span class="reference">{{ ticket.reference }}</span>
			<BadgeType :type="ticket.type" />
		</div>
		<p class="titre">{{ ticket.titre }}</p>
		<p class="chemin">{{ chemin }}</p>
		<div class="ligne bas">
			<span class="meta"
				>{{ libellePriorite(ticket.priorite) }} ·
				{{ heures(ticket.estimation_heures) }}</span
			>
			<AvatarInitiales :initiales="ticket.assigne?.initiales" :nom="ticket.assigne?.nom" />
		</div>
	</RouterLink>
</template>

<style scoped>
.carte {
	display: block;
	padding: 12px 14px;
	border: 1px solid var(--bordure);
	border-radius: var(--rayon-carte);
	background: var(--surface);
	box-shadow: var(--ombre);
	color: inherit;
	text-decoration: none;
	cursor: grab;
}
.carte:hover {
	border-color: #c7cdd6;
}
.ligne {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 8px;
}
.titre {
	margin: 8px 0 6px;
	font-size: 14px;
	font-weight: 500;
}
.chemin,
.meta {
	margin: 0;
	color: var(--texte-2);
	font-size: 13px;
}
.bas {
	margin-top: 10px;
}
</style>
