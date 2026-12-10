import { createRouter, createWebHistory } from 'vue-router'
import { quandNonAuthentifie } from '@/api/client'
import { useSessionStore } from '@/stores/session'

declare module 'vue-router' {
	interface RouteMeta {
		/** Page accessible sans être connecté (connexion). */
		public?: boolean
		titre?: string
		admin?: boolean
	}
}

const router = createRouter({
	history: createWebHistory(import.meta.env.BASE_URL),
	routes: [
		{ path: '/', redirect: { name: 'kanban' } },
		{
			path: '/connexion',
			name: 'connexion',
			component: () => import('@/views/ConnexionVue.vue'),
			meta: { public: true, titre: 'Connexion' },
		},
		{
			path: '/kanban',
			name: 'kanban',
			component: () => import('@/views/KanbanVue.vue'),
			meta: { titre: 'Kanban' },
		},
		{
			path: '/liste',
			name: 'liste',
			component: () => import('@/views/ListeVue.vue'),
			meta: { titre: 'Liste' },
		},
		{
			path: '/tickets/:reference',
			name: 'ticket',
			component: () => import('@/views/TicketVue.vue'),
			props: true,
			meta: { titre: 'Ticket' },
		},
		{
			path: '/statistiques',
			name: 'statistiques',
			component: () => import('@/views/StatistiquesVue.vue'),
			meta: { titre: 'Statistiques' },
		},
		{
			path: '/administration',
			name: 'administration',
			component: () => import('@/views/AdministrationVue.vue'),
			meta: { titre: 'Administration', admin: true },
			redirect: { name: 'admin-utilisateurs' },
			children: [
				{
					path: 'utilisateurs',
					name: 'admin-utilisateurs',
					component: () => import('@/components/administration/OngletUtilisateurs.vue'),
					meta: { titre: 'Utilisateurs' },
				},
				{
					path: 'referentiels',
					name: 'admin-referentiels',
					component: () => import('@/components/administration/OngletReferentiels.vue'),
					meta: { titre: 'Applications et catégories' },
				},
				{
					path: 'types',
					name: 'admin-types',
					component: () => import('@/components/administration/OngletTypes.vue'),
					meta: { titre: 'Types de ticket' },
				},
				{
					path: 'services',
					name: 'admin-services',
					component: () => import('@/components/administration/OngletServices.vue'),
					meta: { titre: 'Services et clés' },
				},
				{
					path: 'webhooks',
					name: 'admin-webhooks',
					component: () => import('@/components/administration/OngletWebhooks.vue'),
					meta: { titre: 'Webhooks' },
				},
			],
		},
		{
			path: '/mon-compte',
			name: 'mon-compte',
			component: () => import('@/views/MonMotDePasseVue.vue'),
			meta: { titre: 'Mon mot de passe' },
		},
		{ path: '/:chemin(.*)*', redirect: { name: 'kanban' } },
	],
})

router.beforeEach(async (vers) => {
	const session = useSessionStore()
	await session.verifier()

	if (vers.meta.public) {
		return session.connecte && vers.name === 'connexion' ? { name: 'kanban' } : true
	}
	if (!session.connecte) {
		return { name: 'connexion', query: { retour: vers.fullPath } }
	}
	if (vers.meta.admin && !session.estAdmin) {
		return { name: 'kanban' }
	}
	return true
})

router.afterEach((vers) => {
	const titre = vers.name === 'ticket' ? String(vers.params.reference) : vers.meta.titre
	document.title = titre ? `${titre} · Tickets` : 'Tickets'
})

// Session expirée pendant l'utilisation : retour à l'écran de connexion.
quandNonAuthentifie(() => {
	const session = useSessionStore()
	if (!session.connecte) return
	session.oublier()
	void router.push({ name: 'connexion', query: { retour: router.currentRoute.value.fullPath } })
})

export default router
