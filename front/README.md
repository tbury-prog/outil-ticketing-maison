# Interface de l'équipe (front)

Vue 3 (`<script setup>`, TypeScript), Pinia, Vue Router, Vite. Écrans du lot 2 : Kanban, liste, détail d'un ticket.

Installation, lancement et tests : voir le [README principal](../README.md#interface-de-léquipe-front).

## Organisation

```text
src/
├── api/          appels à l'API (axios, session Sanctum + jeton XSRF)
├── components/   composants communs, mise en page, tickets
├── composables/  état de la liste (URL + préférences)
├── domaine/      libellés, formats et phrases de l'historique (sans Vue)
├── router/       routes et garde de connexion
├── stores/       Pinia : session, référentiels, Kanban, notifications
├── styles/       styles globaux (charte du § 12.0)
├── types/        types des réponses de l'API
└── views/        une vue par écran
tests/            tests unitaires (Vitest), en miroir de src/
e2e/              parcours de bout en bout (Playwright)
```

Règle de sécurité : jamais de `v-html` (le lint et un test unitaire le vérifient).
