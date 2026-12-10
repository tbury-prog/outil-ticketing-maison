// Messages courts affichés en bas de l'écran (succès, erreurs).
import { defineStore } from 'pinia'
import { ref } from 'vue'

export interface Notification {
	id: number
	type: 'succes' | 'erreur'
	message: string
}

export const useNotificationsStore = defineStore('notifications', () => {
	const liste = ref<Notification[]>([])
	let compteur = 0

	function ajouter(type: Notification['type'], message: string, dureeMs = 5000): void {
		const id = ++compteur
		liste.value.push({ id, type, message })
		setTimeout(() => retirer(id), dureeMs)
	}

	function retirer(id: number): void {
		liste.value = liste.value.filter((n) => n.id !== id)
	}

	return {
		liste,
		succes: (message: string) => ajouter('succes', message),
		erreur: (message: string) => ajouter('erreur', message, 8000),
		retirer,
	}
})
