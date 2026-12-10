# Outil de ticketing

Service de ticketing maison : centralise les demandes (bugs, améliorations, nouvelles fonctionnalités)
de l'équipe et des utilisateurs du CRM, avec un Kanban, une liste exportable, des statistiques et une API REST.

- Référence fonctionnelle : [CAHIER_DES_CHARGES.md](CAHIER_DES_CHARGES.md)
- Consignes de développement : [CLAUDE.md](CLAUDE.md)
- Maquettes : [docs/maquettes/](docs/maquettes/)

## État d'avancement

| Lot | Contenu | État |
|---|---|---|
| 1. Socle API | Laravel, migrations, authentification, tickets, catégories, commentaires, historique, vue publique, OpenAPI | ✅ fait |
| 2. Interface équipe | Vue 3 : Kanban, liste, détail | ✅ fait |
| 3. Export et stats | `/export.xlsx`, `/stats`, écran Statistiques | ✅ fait |
| 4. Services et webhooks | Administration, webhooks signés | à faire |
| 5. Intégration au CRM | Dans le dépôt du CRM | à faire |
| 6. Mise en production | Docker de production, HTTPS, sauvegardes | à faire |

## Structure

```
├── api/                  projet Laravel 13 (PHP 8.3+)
├── front/                projet Vue 3 (lot 2)
├── docs/maquettes/       maquettes de référence
└── docker-compose.yml    environnement de développement : api, worker, base MySQL
```

## Installation

### Option A — Docker (recommandé)

Prérequis : Docker et Docker Compose.

```bash
cp .env.example .env              # puis remplir DB_PASSWORD et DB_ROOT_PASSWORD
cp api/.env.example api/.env
docker compose up -d --build
docker compose exec api php artisan key:generate
docker compose exec api php artisan migrate --seed
```

- API : http://localhost:8000/api/v1
- Documentation OpenAPI : http://localhost:8000/docs/api
- MySQL exposé sur le port 3307 de la machine (pour ne pas gêner un MySQL local).

Le seeder affiche **une seule fois** le mot de passe des comptes créés
(sauf si `SEED_MOT_DE_PASSE` est renseigné dans `api/.env`).

### Option B — en local (Laragon, PHP 8.3+, MySQL 8)

Extensions PHP nécessaires en plus des habituelles : `gd` et `zip` (export Excel). Sous Laragon,
`zip` est désactivée par défaut : décommenter `extension=zip` dans le `php.ini`.

```bash
cd api
composer install
cp .env.example .env
php artisan key:generate
# créer les bases « tickets » et « tickets_test » (utf8mb4)
php artisan migrate --seed
php artisan serve
```

### Interface de l'équipe (front)

Prérequis : Node.js 22 ou plus récent. L'API doit tourner (option A ou B).

```bash
cd front
cp .env.example .env              # API_PROXY_CIBLE : URL de l'API (http://localhost:8000 par défaut)
npx --yes npm@11 install          # npm 10 plante sur ce projet (bug d'arborist) : utiliser npm 11
npm run dev
```

- Interface : http://localhost:5173 (le serveur Vite relaie `/api`, `/sanctum` et `/docs` vers l'API :
  le front et l'API partagent ainsi la même origine, ce qu'exige l'authentification par session de Sanctum).
- Se connecter avec un compte créé par le seeder (`tom@tickets.local`, rôle admin, par exemple).
- Build de production : `npm run build` (le dossier `front/dist` sera servi au lot 6).

## Comptes et accès

Le seeder crée :

| Compte | Rôle |
|---|---|
| `tom@tickets.local` | admin |
| `tuteur@tickets.local` | admin |
| `patron@tickets.local` | lecteur |

…ainsi que les applications CRM / GUIDES / API, des catégories d'exemple et le service `crm`.
En environnement `local`, des tickets de démonstration sont ajoutés, dont une quarantaine antidatés
sur les 6 derniers mois pour que le tableau de bord ait quelque chose à montrer
(`php artisan db:seed --class=DemoHistoriqueSeeder` pour les ajouter à une base existante).

**Interface équipe** : Sanctum en mode SPA. Le front appelle `GET /sanctum/csrf-cookie`,
puis `POST /api/v1/auth/login`. L'origine du front est définie par `FRONTEND_URL` et
`SANCTUM_STATEFUL_DOMAINS` dans `api/.env`.

**Services** (CRM, Guides…) : jeton Sanctum dans l'en-tête `Authorization: Bearer <jeton>`.
En attendant l'écran d'administration (lot 4), un jeton se crée en ligne de commande :

```bash
php artisan tickets:creer-jeton crm
# abilities par défaut : tickets:create, tickets:read-own, comments:create
php artisan tickets:creer-jeton crm --ability=tickets:read --ability=tickets:create
```

Le jeton n'est affiché qu'une fois (seul son hachage est stocké).

## Exemple d'appel d'un service

```bash
curl -X POST http://localhost:8000/api/v1/tickets \
  -H "Authorization: Bearer <jeton>" -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"application":"CRM","type":"amelioration","titre":"Pouvoir filtrer les contacts par ville",
       "priorite":"normale","demandeur":{"id":"1234","nom":"Marie Dupont","email":"marie@exemple.fr"}}'

curl http://localhost:8000/api/v1/demandeurs/crm/1234/tickets \
  -H "Authorization: Bearer <jeton>" -H "Accept: application/json"
```

## Tests et qualité

Les tests tournent sur une vraie base MySQL (`tickets_test`, voir `api/phpunit.xml`).

```bash
cd api
./vendor/bin/pest          # tests (Pest)
./vendor/bin/pint          # formatage PHP (Pint)
composer audit             # failles connues dans les dépendances
```

Front :

```bash
cd front
npm run test:unit -- --run # tests unitaires (Vitest), dans tests/ en miroir de src/
npm run type-check         # vérification des types (vue-tsc)
npm run lint               # oxlint + ESLint (v-html interdit)
npm run format             # Prettier
# Parcours de bout en bout (Playwright) : l'API et la base seedée doivent tourner.
# Le test crée de vrais tickets : à lancer sur une base de développement uniquement.
npx playwright install chromium   # la première fois
E2E_EMAIL=tom@tickets.local E2E_MOT_DE_PASSE=<mot de passe du seeder> npm run test:e2e
```

Avec Docker : `docker compose exec api ./vendor/bin/pest` (créer d'abord la base `tickets_test`
dans le conteneur `base`, et passer `DB_HOST=base`).

## Configuration

Toute la configuration passe par les fichiers `.env` (jamais de secret dans le code) :

| Fichier | Contenu |
|---|---|
| `.env` (racine) | identifiants de la base MySQL du `docker-compose.yml` |
| `api/.env` | configuration Laravel : base, `FRONTEND_URL`, `SANCTUM_STATEFUL_DOMAINS`, `API_RATE_LIMIT` (60 req/min par jeton de service), `API_RATE_LIMIT_EQUIPE` (600 req/min par membre de l'équipe), `SEED_MOT_DE_PASSE` |
| `front/.env` | `API_PROXY_CIBLE` : URL de l'API pour le serveur de développement Vite |

Les fichiers `.env.example` sont tenus à jour.

## Déploiement, sauvegarde et restauration

À documenter au lot 6 (Docker Compose de production, HTTPS, sauvegarde quotidienne conservée 30 jours).
