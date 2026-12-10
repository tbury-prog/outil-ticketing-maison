# Consignes du projet outil-ticketing

- La référence fonctionnelle est CAHIER_DES_CHARGES.md : la lire avant toute tâche.
  En cas de doute ou de contradiction, poser la question au lieu d'inventer.
- Travailler lot par lot (§ 15). Ne pas commencer un lot tant que le précédent n'a pas ses tests verts.
- Respecter exactement les noms du cahier des charges (tables, champs, enums, routes, statuts).
- Les maquettes de référence sont dans docs/maquettes/ : les regarder avant de coder un écran.
- Backend : Laravel, Form Requests, API Resources, Policies, logique métier hors des contrôleurs,
  historique centralisé, tests Pest pour chaque règle et chaque route.
- Frontend : Vue 3 avec <script setup>, Pinia, Vue Router. Jamais de v-html.
- Aucun secret dans le code : tout passe par .env, avec un .env.example à jour.
- Après chaque fonctionnalité : lancer les tests et le linting, et mettre à jour la doc OpenAPI et le README.
- Commits petits et explicites, sur une branche par lot (lot-1-socle-api, etc.).
