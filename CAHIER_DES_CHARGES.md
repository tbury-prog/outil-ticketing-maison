# Cahier des charges — Outil de ticketing

> Document de référence pour le développement avec Claude Code.
> À placer à la racine du dépôt `outil-ticketing`.
> Version 1.0 — 10/12/2026 — Rédigé par Tom Bury (alternant), à valider avec le tuteur.

---

## 1. Contexte

L'équipe de développement compte deux personnes :

- **Tom** (alternant) développe le **CRM** : API Laravel, application Vue.js et documentation.
- **Le tuteur** développe les **guides touristiques**, leurs **interfaces de gestion**, et l'**API de liaison** qui relie les guides entre eux et au CRM.

Aujourd'hui, les demandes d'amélioration et les bugs passent par trois canaux :

- les messages entre Tom et le tuteur sur **Google Chat** ;
- un **gros fichier Excel** tenu par le tuteur (catégories, sous-catégories, tâche, description, estimation du temps) ;
- les **messages directs** des utilisateurs du CRM au tuteur.

Les problèmes constatés :

- aucune historisation ;
- un risque de perte d'information ;
- aucune notion de statut (à faire, en cours, en test, fait) ;
- aucune vue d'ensemble ni aucune statistique à présenter à la direction.

## 2. Objectifs

1. **Centraliser** toutes les demandes (internes et utilisateurs) dans un seul outil.
2. **Suivre** chaque demande de bout en bout, avec un statut et un historique complet.
3. **Offrir deux vues** sur les mêmes données : un **Kanban** (façon de travailler de Tom) et une **liste ligne par ligne** exportable en **Excel** (façon de travailler du tuteur).
4. **Produire des statistiques** simples, à présenter régulièrement au patron.
5. **Permettre aux utilisateurs du CRM** de faire une demande et de suivre son avancement, sans passer par des messages privés.
6. **Exposer une API REST** pour que les autres services (CRM, guides, API de liaison…) créent et consultent des tickets.
7. **Posséder l'outil « à vie »** : un code maison, hébergé en interne, sans licence ni dépendance à un éditeur.

## 3. Choix effectués et solutions écartées

Plusieurs outils open source ont été étudiés et testés avant de décider de développer l'outil :

| Outil | Verdict | Raison |
|---|---|---|
| **Plane** (Community Edition, AGPL) | Écarté | Trop complexe (« usine à gaz ») pour deux personnes. Champs personnalisés et tableaux de bord réservés à la version payante. Formulaire public et entrée par e-mail réservés au plan Business. |
| **OpenProject** | Écarté | Kanban par statut réservé à l'édition Enterprise. |
| **Redmine** | Écarté | Fonctionnellement adapté, mais interface datée. |
| **Kanboard** | Écarté | Fonctionnellement adapté (catégories, estimation, stats intégrées), mais interface jugée trop laide. En mode maintenance. |
| **Vikunja** (AGPL) | Écarté après test | Interface appréciée, mais pas d'estimation de temps ni de stats, pas d'export Excel direct. Le personnaliser obligerait à maintenir un fork. |
| **Helpdesk** (GLPI, Zammad, FreeScout) | Pas maintenant | Pertinent si le volume de demandes d'utilisateurs devient important. À reconsidérer plus tard. |

**Décision :** développer un **service de ticketing maison**, dans la **même stack que le CRM** (Laravel + Vue.js), avec un périmètre volontairement réduit. Les tests d'outils existants ont servi à définir ce périmètre :
- on garde la simplicité et les vues multiples sur les mêmes données ;
- on ajoute ce qui manquait : estimation, export Excel, statistiques, intégration au CRM.

## 4. Acteurs et rôles

| Acteur | Accès | Rôle dans l'outil |
|---|---|---|
| **Admin** (Tom, le tuteur) | Interface équipe | Tous les droits : tickets, catégories, applications, utilisateurs, clés d'API, webhooks. |
| **Membre** | Interface équipe | Créer, modifier et commenter les tickets. Voir les stats. |
| **Lecteur** (le patron) | Interface équipe | Lecture seule des tickets et des statistiques. |
| **Service** (CRM, guides, API de liaison…) | API REST, par clé d'API | Créer des tickets et lire ceux de ses utilisateurs, selon les droits de sa clé. |
| **Utilisateur du CRM** (demandeur) | Écrans dans le CRM uniquement | Faire une demande, suivre ses demandes, lire les réponses publiques. **Il n'a pas de compte dans l'outil de ticketing.** |

## 5. Périmètre

### 5.1 Version 1 (MVP)

- Tickets avec tous leurs champs (§ 7).
- Applications et catégories / sous-catégories paramétrables.
- Kanban par statut, avec glisser-déposer.
- Liste filtrable, triable et paginée.
- Export Excel de la liste filtrée.
- Détail d'un ticket : commentaires (internes ou publics) et historique automatique.
- Tableau de bord des statistiques.
- API REST v1 documentée en OpenAPI.
- Authentification de l'équipe et clés d'API pour les services.
- Webhooks sortants.
- Intégration au CRM : formulaire « Faire une demande » et page « Mes demandes ».
- Déploiement Docker, avec sauvegardes.

### 5.2 Hors périmètre (V2 et au-delà)

- Pièces jointes.
- Notifications par e-mail envoyées par l'outil (en V1, c'est le CRM qui notifie, grâce aux webhooks).
- Sous-tâches et dépendances entre tickets.
- Suivi du temps réellement passé.
- Connexion unique (SSO) avec les comptes du CRM.
- Texte riche (Markdown ou HTML) dans les descriptions et les commentaires.
- Création de tickets par e-mail.

## 6. Règles métier

### 6.1 Statuts internes

Ordre du Kanban :

| Code | Libellé | Couleur | Groupe |
|---|---|---|---|
| `a_trier` | À trier | `#6B7280` | Ouvert |
| `a_faire` | À faire | `#2563EB` | Ouvert |
| `en_cours` | En cours | `#D97706` | Ouvert |
| `en_test` | En test | `#7C3AED` | Ouvert |
| `fait` | Fait | `#059669` | Fermé |
| `refuse` | Refusé | `#DC2626` | Fermé |

- Un ticket créé par un **service** (le CRM, par exemple) arrive toujours en `a_trier`.
- Un ticket créé par l'**équipe** arrive par défaut en `a_faire`. Le statut est modifiable à la création.
- Toutes les transitions sont autorisées en V1 (pas de workflow imposé).
- Passage à `fait` ou `refuse` : `termine_le` = maintenant.
- Réouverture (passage d'un statut fermé à un statut ouvert) : `termine_le` = null.
- Un passage à `refuse` **exige un commentaire public** qui explique le refus au demandeur.

### 6.2 Statuts publics (vus par les demandeurs)

Les demandeurs ne voient jamais les statuts internes, seulement ces 4 étapes (plus le refus) :

| Statut interne | Statut public | Étape (0–3) |
|---|---|---|
| `a_trier` | Reçue | 0 |
| `a_faire` | Prise en compte | 1 |
| `en_cours`, `en_test` | En cours | 2 |
| `fait` | Livrée | 3 |
| `refuse` | Non retenue | 1 |

### 6.3 Référence des tickets

- Format : `PREFIXE-NUMERO` (par exemple `CRM-40`, `GUI-17`, `API-12`).
- Le préfixe est celui de l'**application** du ticket.
- La numérotation est **séquentielle par application**, sans trou, et unique. Elle doit être sûre en cas de créations simultanées (verrou ou séquence en base).
- La référence est l'identifiant public utilisé dans l'API et dans l'interface. L'`id` interne n'est jamais exposé.
- Si un ticket change d'application, il **garde sa référence**.

### 6.4 Champs et valeurs

- **Type :** `bug` (Bug), `amelioration` (Amélioration), `nouveaute` (Nouvelle fonctionnalité). *Depuis le 10/12/2026, ce sont les types de départ d'une liste gérée dans l'administration (§ 18.6, point 4).*
- **Priorité :** `basse`, `normale`, `haute`. Correspondance avec le formulaire du CRM :
  - « Non, c'est un confort » → `basse` ;
  - « Ça me ralentit » → `normale` ;
  - « Je suis bloqué » → `haute`.
- **Estimation :** en heures, décimal (pas de 0,5), facultative. Vide = « à estimer ».
- **Catégories :** deux niveaux au maximum (catégorie › sous-catégorie), rattachées à une application.

### 6.5 Historique

- **Toute modification** d'un champ d'un ticket crée une ligne d'historique : auteur, champ, ancienne valeur, nouvelle valeur, date. Ça inclut la création et chaque ajout de commentaire.
- L'historique est **en lecture seule** : il n'est jamais modifié ni supprimé.
- L'auteur est soit un utilisateur de l'équipe, soit un service (par exemple « Service CRM »).

### 6.6 Commentaires

- Visibilité `interne` (par défaut, vue seulement par l'équipe) ou `publique` (vue aussi par le demandeur).
- Un commentaire ajouté par un service est toujours `publique` : c'est le demandeur qui écrit.
- Les commentaires ne sont pas modifiables en V1. Un admin peut les supprimer, et la suppression est historisée.

### 6.7 Suppression

- Pas de suppression physique des tickets : suppression logique (`deleted_at`), réservée aux admins.
- Un ticket supprimé disparaît des listes, des stats et des exports.

## 7. Modèle de données

> Nommage en français, cohérent avec le métier. SGBD : **le même que celui du CRM**. Tous les horodatages sont en UTC.

```
applications
  id                bigint PK
  code              varchar(20) unique        -- ex. CRM, GUIDES, API
  nom               varchar(100)
  prefixe           varchar(10) unique        -- ex. CRM, GUI, API
  dernier_numero    int default 0             -- pour la numérotation séquentielle
  active            bool default true
  timestamps

categories
  id                bigint PK
  application_id    FK applications
  parent_id         FK categories null        -- null = catégorie, sinon sous-catégorie
  nom               varchar(100)
  ordre             int default 0
  active            bool default true
  timestamps
  -- contrainte : un parent ne peut pas lui-même avoir de parent (2 niveaux max)

utilisateurs  (équipe uniquement)
  id                bigint PK
  nom               varchar(100)
  initiales         varchar(3)
  email             varchar(255) unique
  password          varchar
  role              enum(admin, membre, lecteur)
  actif             bool default true
  timestamps

tickets
  id                bigint PK
  reference         varchar(20) unique        -- CRM-40
  application_id    FK applications
  categorie_id      FK categories null
  titre             varchar(200)
  description       text null                 -- texte simple uniquement
  type              code d'un type de types_ticket (§ 18.6, point 4)
  priorite          enum(basse, normale, haute) default normale
  estimation_heures decimal(6,1) null
  statut            enum(a_trier, a_faire, en_cours, en_test, fait, refuse)
  position          int                       -- ordre dans la colonne du Kanban
  assigne_id        FK utilisateurs null
  createur_type     enum(utilisateur, service)
  createur_id       bigint                    -- id de l'utilisateur ou de la clé d'API
  source            varchar(50) null          -- ex. crm (null = créé par l'équipe)
  demandeur_externe_id varchar(100) null      -- id de l'utilisateur dans la source
  demandeur_nom     varchar(150) null
  demandeur_email   varchar(255) null
  termine_le        timestamp null
  timestamps, deleted_at
  index (statut, application_id), (source, demandeur_externe_id), (termine_le)

commentaires
  id                bigint PK
  ticket_id         FK tickets
  auteur_type       enum(utilisateur, service)
  auteur_id         bigint
  auteur_nom        varchar(150)              -- figé à l'écriture (nom du demandeur pour un service)
  texte             text
  visibilite        enum(interne, publique) default interne
  timestamps, deleted_at

historique
  id                bigint PK
  ticket_id         FK tickets
  auteur_type       enum(utilisateur, service)
  auteur_id         bigint
  auteur_nom        varchar(150)
  action            varchar(50)               -- creation, modification, commentaire, suppression…
  champ             varchar(50) null
  ancienne_valeur   text null
  nouvelle_valeur   text null
  created_at

services  (clients de l'API)
  id                bigint PK
  nom               varchar(100)              -- ex. CRM, Guides
  source            varchar(50) unique        -- valeur mise dans tickets.source
  application_defaut_id FK applications null
  actif             bool
  timestamps
  -- les clés d'API sont des jetons Sanctum rattachés au service (abilities = droits)

webhooks
  id                bigint PK
  service_id        FK services null
  url               varchar(500)
  evenements        json                      -- ["ticket.cree", "ticket.statut_change", …]
  secret            varchar(64)               -- pour la signature HMAC
  actif             bool
  timestamps

webhook_livraisons
  id, webhook_id, evenement, payload json, statut_http int null,
  tentatives int, livre_le timestamp null, derniere_erreur text null, timestamps
```

## 8. API REST

### 8.1 Conventions

- Préfixe : `/api/v1`. Format : JSON (UTF-8), sauf l'export.
- Les tickets sont identifiés par leur **référence** dans les URL (`/tickets/CRM-40`).
- Pagination : `?page=1&per_page=50` (100 au maximum). Réponse :
  ```json
  { "data": [ ... ], "meta": { "page": 1, "per_page": 50, "total": 128 } }
  ```
- Erreurs : codes HTTP standard. Une erreur de validation renvoie `422` :
  ```json
  { "message": "Données invalides", "errors": { "titre": ["Le titre est obligatoire."] } }
  ```
- Dates au format ISO 8601 (UTC).
- Réponses construites avec des **API Resources** Laravel : aucun champ interne exposé par accident.
- Documentation **OpenAPI** générée automatiquement (paquet `dedoc/scramble`), servie sur `/docs/api`.

### 8.2 Authentification

- **Interface équipe :** Laravel **Sanctum** en mode SPA (cookie de session et protection CSRF).
- **Services :** jeton Sanctum (`Authorization: Bearer <jeton>`) rattaché à un `service`, avec des **abilities** :

| Ability | Permet |
|---|---|
| `tickets:create` | Créer un ticket (forcé en `a_trier`, avec `source` = celle du service) |
| `tickets:read-own` | Lire les tickets de sa `source` via `/demandeurs/...` (vue publique) |
| `tickets:read` | Lire tous les tickets (vue complète). Réservé aux services de confiance. |
| `comments:create` | Ajouter un commentaire public sur un ticket de sa source |

- Les jetons sont stockés hachés (fonctionnement natif de Sanctum). Ils sont affichés **une seule fois** à la création, dans l'écran d'administration.
- **Limitation de débit :** 60 requêtes par minute et par jeton (configurable).
- **CORS :** seulement l'origine de l'interface équipe. Les services appellent l'API depuis leur backend, jamais depuis un navigateur.

### 8.3 Routes

| Méthode | Route | Qui | Rôle |
|---|---|---|---|
| POST | `/auth/login` · `/auth/logout` · GET `/auth/me` | Équipe | Connexion de l'équipe |
| GET | `/tickets` | Équipe, `tickets:read` | Liste. Filtres : `application`, `statut` (multiple), `type`, `priorite`, `assigne`, `categorie`, `q` (recherche dans la référence, le titre et la description), `ouverts=1`. Tri : `sort=-created_at`, `priorite`, `estimation_heures`… |
| POST | `/tickets` | Équipe, `tickets:create` | Créer un ticket |
| GET | `/tickets/{ref}` | Équipe, `tickets:read` | Détail complet |
| PATCH | `/tickets/{ref}` | Équipe (sauf lecteur) | Modifier un ou plusieurs champs. Historique automatique. |
| PATCH | `/tickets/{ref}/position` | Équipe (sauf lecteur) | Déplacement dans le Kanban : `{ "statut": "en_test", "position": 2 }` |
| DELETE | `/tickets/{ref}` | Admin | Suppression logique |
| GET | `/tickets/{ref}/commentaires` | Équipe | Tous les commentaires |
| POST | `/tickets/{ref}/commentaires` | Équipe, `comments:create` | `{ "texte": "...", "visibilite": "interne" }` |
| GET | `/tickets/{ref}/historique` | Équipe | Historique, du plus récent au plus ancien |
| GET | `/demandeurs/{source}/{externalId}/tickets` | `tickets:read-own` (même source) | « Mes demandes » : vue publique (§ 8.4) |
| GET | `/demandeurs/{source}/{externalId}/tickets/{ref}` | `tickets:read-own` | Détail public d'une demande |
| GET | `/applications` · `/categories?application=CRM` | Équipe, services | Référentiels (pour les listes déroulantes) |
| POST / PATCH / DELETE | `/applications`, `/categories` | Admin | Gestion des référentiels |
| GET | `/stats?du=2026-07-01&au=2026-12-31&application=CRM` | Équipe (lecteur compris) | Indicateurs (§ 10) |
| GET | `/export.xlsx` | Équipe (lecteur compris) | Export Excel, avec les **mêmes filtres** que `GET /tickets` |
| CRUD | `/admin/utilisateurs`, `/admin/services`, `/admin/services/{id}/jetons`, `/admin/webhooks` | Admin | Administration |
| GET | `/admin/webhooks/{id}/livraisons` | Admin | Journal des envois de webhooks |

### 8.4 Exemples

**Création d'un ticket par le CRM :**

```http
POST /api/v1/tickets
Authorization: Bearer <jeton du service CRM>

{
  "application": "CRM",
  "type": "amelioration",
  "titre": "Pouvoir filtrer les contacts par ville",
  "description": "Aujourd'hui je dois parcourir toute la liste…",
  "priorite": "normale",
  "demandeur": { "id": "1234", "nom": "Marie Dupont", "email": "marie@exemple.fr" }
}
```

Réponse `201` :

```json
{ "data": { "reference": "CRM-48", "statut": "a_trier", "statut_public": "recue", "created_at": "..." } }
```

**Vue publique d'une demande** (`/demandeurs/crm/1234/tickets`) :

```json
{
  "data": [{
    "reference": "CRM-42",
    "titre": "SIRET obligatoire à la création d'une entreprise",
    "type": "amelioration",
    "statut_public": "prise_en_compte",
    "etape": 1,
    "created_at": "2026-11-25T09:12:00Z",
    "commentaires_publics": [
      { "auteur": "Équipe", "texte": "Prévu pour la prochaine mise à jour.", "created_at": "..." }
    ]
  }]
}
```

La vue publique n'expose **jamais** : les commentaires internes, l'assigné, l'estimation, la priorité interne ni l'historique.

## 9. Webhooks

- **Événements :**
  - `ticket.cree` ;
  - `ticket.statut_change` (avec l'ancien et le nouveau statut, interne et public) ;
  - `commentaire.public_ajoute`.
- Un webhook rattaché à un service ne reçoit que les événements des tickets de **sa source**. Un webhook sans service reçoit tout.
- **Charge utile :**
  ```json
  { "evenement": "ticket.statut_change", "date": "...", "data": { "reference": "CRM-42", "source": "crm",
    "demandeur_externe_id": "1234", "statut": "fait", "statut_public": "livree", "ancien_statut": "en_test" } }
  ```
- **Signature :** en-tête `X-Tickets-Signature: sha256=<HMAC-SHA256(secret, corps brut)>`, et en-tête `X-Tickets-Evenement`.
- **Envoi asynchrone** par une file d'attente Laravel (queue). Délai d'attente de 10 s. **5 tentatives** avec un délai croissant (1 min, 5 min, 30 min, 2 h, 6 h).
- Chaque envoi est journalisé dans `webhook_livraisons`.
- **Usage prévu :** le CRM reçoit `ticket.statut_change` et `commentaire.public_ajoute`, et notifie l'utilisateur concerné.

## 10. Statistiques

Calculées côté API (`GET /stats`), sur une période choisie (par défaut les 6 derniers mois), filtrables par application. Les tickets supprimés sont exclus.

| Indicateur | Définition |
|---|---|
| Tickets ouverts | Nombre de tickets dont le statut est dans le groupe « Ouvert ». Préciser combien sont `a_trier`. |
| Terminés ce mois-ci | `statut = fait` et `termine_le` dans le mois en cours. Comparaison avec le mois précédent. |
| Délai moyen de traitement | Moyenne de `termine_le − created_at` (en jours, 1 décimale) des tickets `fait` sur la période. |
| Temps estimé restant | Somme de `estimation_heures` des tickets ouverts. Indiquer combien ne sont pas estimés. |
| Créés et terminés par mois | Deux séries mensuelles sur la période. |
| Répartition des ouverts | Par application et par type. |
| Plus anciens ouverts | Les 5 tickets ouverts les plus anciens, avec leur âge en jours. |

L'export PDF et l'envoi mensuel automatique par e-mail du tableau de bord sont **facultatifs en V1** : à faire en dernier, si le temps le permet.

## 11. Export Excel

- Format `.xlsx` (paquet `maatwebsite/excel`).
- Mêmes filtres et même tri que la liste affichée.
- **Colonnes :** Référence, Titre, Application, Catégorie, Sous-catégorie, Type, Priorité, Estimation (h), Statut, Assigné, Demandeur, Source, Créé le, Mis à jour le, Terminé le, Description.
- Première ligne en en-tête figé, avec filtres automatiques Excel. Dates au format français. Estimation en nombre (et non en texte), pour pouvoir faire des sommes.
- Nom du fichier : `tickets_AAAA-MM-JJ.xlsx`.

## 12. Écrans

> Les maquettes de référence sont dans `docs/maquettes/` (captures PNG exportées depuis le canevas de maquettes).
> Les écrans 12.1 à 12.4 font partie de l'**interface équipe** (application Vue du service Tickets).
> Les écrans 12.5 et 12.6 sont **dans le CRM** (application Vue du CRM, qui passe par le backend Laravel du CRM).

### 12.0 Charte graphique (issue des maquettes)

- Police : **Inter** (400, 500, 600, 700).
- Couleurs :
  - fond `#F7F8FA` ; surfaces `#FFFFFF` ; bordures `#E5E7EB` ;
  - texte `#111827` ; texte secondaire `#4B5563` et `#6B7280` ;
  - primaire `#2563EB` (survol et actif `#1D4ED8`, fond actif `#EFF6FF`).
- **Badges de type :**
  - Bug : fond `#FEE2E2`, texte `#991B1B` ;
  - Amélioration : fond `#DBEAFE`, texte `#1E40AF` ;
  - Nouveauté : fond `#DCFCE7`, texte `#166534`.
- **Couleurs de statut :** voir § 6.1.
- **Rayons :** 8 px (boutons et champs), 10 px (cartes), 12 px (panneaux), pilules à 999 px.
- **Mise en page de l'interface équipe :** barre latérale de 232 px à gauche (logo « Tickets », sections **Espace équipe** — Kanban, Liste, Statistiques — et **Administration** pour les admins), contenu à droite avec 28 px × 32 px de marge.
- **Accessibilité :**
  - vrais `<button>`, `<a>` et `<label>` ;
  - contraste ≥ 4,5:1 ;
  - zones cliquables ≥ 40 px ;
  - `aria-label` sur les boutons qui n'ont qu'une icône.
- Responsive : la barre latérale passe au-dessus du contenu sur mobile, et les tableaux défilent horizontalement.

### 12.1 Kanban (`docs/maquettes/01-kanban.png`)

- **En-tête :** titre « Kanban », sous-titre « N tickets · X h estimées restantes », champ de recherche et bouton « + Nouveau ticket ».
- **Filtres :** des pilules d'application (Toutes / CRM / Guides / API), puis les menus Type, Assigné et Priorité.
- **Colonnes :** une par statut, dans l'ordre du § 6.1. Largeur de 270 px, fond `#EEF0F3`, en-tête avec une pastille de couleur, le libellé et le compteur. Défilement horizontal si nécessaire.
- **Carte :** référence et badge de type en haut, titre (14 px, 500), « Application › Catégorie », puis en bas « Priorité · Estimation » et l'avatar avec les initiales de l'assigné (gris si personne n'est assigné).
- **Glisser-déposer** entre les colonnes et à l'intérieur d'une colonne (`PATCH /tickets/{ref}/position`), avec mise à jour optimiste et retour en arrière en cas d'erreur.
  - Déposer une carte dans « Refusé » ouvre une fenêtre qui demande le commentaire public obligatoire.
- Un clic sur une carte ouvre le détail du ticket.
- Les colonnes « Fait » et « Refusé » n'affichent par défaut que les 30 derniers jours, avec un lien « Voir tout ».

### 12.2 Liste (`docs/maquettes/02-liste.png`)

- **En-tête :** titre, boutons « Colonnes » (afficher ou masquer des colonnes), « Exporter Excel » (vert) et « + Nouveau ticket ».
- **Filtres :** recherche, Application, Statut (par défaut : ouverts), Type, et « Grouper par » (aucun / catégorie / application / statut / assigné).
- **Tableau :** ID, Titre (lien vers le détail), Application, Catégorie, Type (badge), Priorité, Estimation (alignée à droite), Statut (pastille et libellé), Assigné, Demandeur, Créé le.
  - Tri en cliquant sur les en-têtes.
  - Pagination.
- **Pied de page :** « N tickets affichés · X h estimées », et la mention que l'export reprend les filtres affichés.
- Les filtres, le tri et les colonnes choisies sont **conservés dans l'URL** (pour partager un lien) et dans le `localStorage` (pour retrouver ses préférences).

### 12.3 Détail d'un ticket (`docs/maquettes/03-ticket.png`)

- Fil d'Ariane, référence, badge de type, titre (modifiable en place).
- **Actions :** « Modifier », et un bouton d'action principal qui change selon le statut (par exemple « Passer en test » quand le ticket est « En cours »).
- **Colonne principale :**
  - description en texte simple, avec les retours à la ligne conservés ;
  - commentaires : avatar, auteur, date, texte, et un badge « Public » sur les commentaires publics. Zone d'ajout avec un interrupteur Interne / Public (Interne par défaut) ;
  - historique : liste chronologique, par exemple « 27/11 09:05 — Tom B. a changé le statut : À faire → En cours ».
- **Panneau de droite :**
  - Statut (liste déroulante colorée) ;
  - Application, Catégorie › Sous-catégorie, Priorité, Estimation, Assigné : tous modifiables ;
  - Demandeur et Source, puis Créé le et Mis à jour (en lecture seule).
- Le lecteur voit tout en lecture seule.

### 12.4 Statistiques (`docs/maquettes/04-stats.png`)

- En-tête avec le sélecteur de période (par défaut les 6 derniers mois) et le filtre par application.
- 4 tuiles d'indicateurs (§ 10).
- Un histogramme groupé « Créés et terminés par mois » (Chart.js via `vue-chartjs`), avec une légende.
- Barres horizontales de répartition par application et par type.
- Un tableau des tickets ouverts les plus anciens.

### 12.5 CRM — Faire une demande (`docs/maquettes/05-demande.png`)

- Intégrée dans la mise en page du CRM, accessible depuis son menu (entrée « Mes demandes »).
- **Champs :**
  - « De quoi s'agit-il ? » : 3 cartes à choix unique — Un bug / Amélioration / Nouvelle fonction ;
  - Application concernée : CRM / Guides touristiques / Je ne sais pas ;
  - Titre (obligatoire, 200 caractères au maximum) ;
  - Description (obligatoire), avec un texte d'aide dans le champ ;
  - « Est-ce que ça vous bloque ? » : 3 boutons radio (correspondance au § 6.4).
- **Panneau de droite « Que se passe-t-il ensuite ? » :** les 4 étapes publiques, chacune avec une phrase d'explication.
- **À l'envoi :** le frontend du CRM appelle le **backend Laravel du CRM**, qui appelle l'API Tickets avec le jeton du service. Le jeton n'est jamais dans le navigateur. La page affiche ensuite une confirmation avec la référence et un lien vers « Mes demandes ».
- **Cas « Je ne sais pas » :** le ticket est créé sur l'application par défaut du service, et l'équipe la corrige au tri.

### 12.6 CRM — Mes demandes (`docs/maquettes/06-mes-demandes.png`)

- Titre, sous-titre et bouton « + Faire une demande ».
- Onglets « En cours (N) » et « Terminées (N) ». Une demande « Livrée » ou « Non retenue » est terminée.
- **Une carte par demande :**
  - « Référence · Type · envoyée le … », puis le titre ;
  - une pilule de statut public (Reçue en gris, Prise en compte en bleu, En cours en ambre, Livrée en vert, Non retenue en rouge) ;
  - une barre d'avancement en 4 segments (Reçue → Prise en compte → En cours → Livrée), colorés jusqu'à l'étape atteinte ;
  - le dernier commentaire public, s'il y en a un, dans un encadré « Réponse de l'équipe ».
- Données récupérées via `/demandeurs/crm/{idUtilisateurCRM}/tickets`, toujours par le backend du CRM.

### 12.7 Administration (sans maquette : interface simple, dans le style général)

- Utilisateurs (création, rôle, désactivation).
- Applications et catégories (création, ordre, désactivation).
- Services et jetons d'API : création, choix des abilities, affichage unique du jeton, révocation, date de dernière utilisation.
- Webhooks : URL, événements, secret (généré), activation, journal des livraisons avec un bouton « Renvoyer ».

## 13. Architecture technique

### 13.1 Stack

| Partie | Choix |
|---|---|
| Backend | **Laravel** (dernière version stable), PHP 8.3+ |
| Authentification | Laravel Sanctum (SPA et jetons avec abilities) |
| Base de données | Même SGBD que le CRM (MySQL / MariaDB ou PostgreSQL) |
| Files d'attente | Laravel Queue (driver `database` en V1, Redis possible plus tard) |
| Export Excel | `maatwebsite/excel` |
| Documentation de l'API | `dedoc/scramble` (OpenAPI 3, généré depuis le code) |
| Tests backend | Pest (ou PHPUnit, selon les habitudes du CRM) |
| Frontend | **Vue 3** (Composition API, `<script setup>`), Vite, Vue Router, Pinia |
| Glisser-déposer | `vuedraggable` (SortableJS) |
| Graphiques | `vue-chartjs` (Chart.js) |
| Tests frontend | Vitest et Vue Test Utils |
| Conteneurs | Docker et Docker Compose |

Le frontend reprend les conventions du CRM (structure des dossiers, client HTTP, linting) pour que les deux projets se ressemblent.

### 13.2 Structure du dépôt

```
outil-ticketing/
├── CAHIER_DES_CHARGES.md     ← ce document
├── CLAUDE.md                 ← consignes pour Claude Code (§ 16)
├── README.md                 ← installation, lancement, déploiement
├── docker-compose.yml        ← api, front, base, worker de queue
├── docs/
│   └── maquettes/            ← 01-kanban.png … 06-mes-demandes.png
├── api/                      ← projet Laravel
└── front/                    ← projet Vue 3
```

Le **code d'intégration côté CRM** (client de l'API Tickets dans Laravel, écrans 12.5 et 12.6, réception des webhooks) est développé **dans le dépôt du CRM**, au lot 5.

### 13.3 Côté backend : organisation

- Contrôleurs fins, avec des **Form Requests** pour la validation et des **API Resources** pour les réponses.
- Logique métier dans des services ou actions dédiés : `CreerTicket`, `ModifierTicket`, `DeplacerTicket`, `GenerateurReference`, `CalculStats`.
- **Policies** Laravel pour les droits (rôles de l'équipe et abilities des jetons).
- **Historique** alimenté de façon centralisée (un observer ou le service de modification), jamais à la main dans les contrôleurs.
- **Événements** Laravel (`TicketCree`, `StatutChange`, `CommentairePublicAjoute`), écoutés pour déclencher les webhooks.
- Tous les noms de champs, d'enums et de routes sont ceux de ce document.

## 14. Exigences non fonctionnelles

### Sécurité

- Les descriptions et commentaires sont du **texte simple**, toujours échappés à l'affichage. **Interdiction d'utiliser `v-html`.**
- Validation stricte de toutes les entrées.
- Droits vérifiés **côté backend** à chaque appel. L'interface ne fait que masquer les actions non autorisées.
- Jetons hachés, limitation de débit, CORS restreint, HTTPS en production.
- En-têtes de sécurité sur le frontend : Content-Security-Policy, X-Frame-Options, X-Content-Type-Options.
- `composer audit` et `npm audit` sans faille critique. **Dependabot** activé sur le dépôt.

### Performance

- Liste et Kanban en moins de 500 ms pour 5 000 tickets (index du § 7, pas de requêtes N+1 : utiliser le chargement anticipé avec `with`).

### Fiabilité

- Webhooks asynchrones, avec nouvelles tentatives. Une panne du CRM ne bloque jamais l'outil.

### Sauvegardes

- Sauvegarde automatique quotidienne de la base, conservée 30 jours. Procédure de restauration testée et documentée.

### Qualité

- Tests automatisés sur :
  - les règles métier (référence, statuts, historique, vue publique, droits) ;
  - chaque route de l'API.
- Linting (Pint côté PHP, ESLint et Prettier côté Vue).

### Documentation

- README : installation, configuration, lancement, déploiement, sauvegarde et restauration.
- OpenAPI à jour.
- Ce cahier des charges, mis à jour à chaque changement de règle.

### Langue

- Interface en français. Code et commentaires en français ou en anglais, selon la convention du CRM, mais de façon cohérente.

## 15. Plan de réalisation

Chaque lot se termine par des tests verts et une démonstration.

| Lot | Contenu | Critères d'acceptation |
|---|---|---|
| **1. Socle API** | Projet Laravel, Docker Compose, migrations (§ 7), seeders (applications CRM / GUIDES / API, catégories d'exemple, 2 admins, 1 lecteur), Sanctum, authentification de l'équipe, CRUD tickets, catégories et commentaires, historique, génération des références, vue publique, OpenAPI | Tous les endpoints du § 8.3 hors stats, export, webhooks et admin fonctionnent et sont testés. Les règles du § 6 sont couvertes par des tests. |
| **2. Interface équipe** | Projet Vue, mise en page, connexion, Kanban avec glisser-déposer, liste, détail d'un ticket, création et modification | Les écrans 12.1 à 12.3 correspondent aux maquettes. Le parcours complet « créer → déplacer → commenter → terminer » fonctionne. |
| **3. Export et stats** | `/export.xlsx`, `/stats`, écran 12.4 | L'export s'ouvre dans Excel avec les bonnes colonnes et les bons filtres. Les indicateurs sont justes sur un jeu de test. |
| **4. Services et webhooks** | Services, jetons avec abilities, webhooks avec signature, file d'attente, nouvelles tentatives et journal, écrans d'administration (12.7) | Un service ne peut pas dépasser ses abilities (tests). Les webhooks sont reçus et signés, et un envoi raté est retenté. |
| **5. Intégration au CRM** | Dans le dépôt du CRM : client de l'API, écrans 12.5 et 12.6, réception des webhooks, notification de l'utilisateur | Un utilisateur du CRM crée une demande, la voit dans « Mes demandes » et voit son statut évoluer. |
| **6. Mise en production** | Docker Compose de production, HTTPS, sauvegardes, reprise de l'Excel du tuteur (import CSV ponctuel), documentation | L'outil tourne sur le serveur de l'entreprise. Sauvegarde et restauration testées. L'Excel du tuteur est importé. |

## 16. Consignes pour Claude Code (à recopier dans `CLAUDE.md`)

```markdown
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
```

## 17. Questions ouvertes (à trancher avec le tuteur)

1. Le SGBD exact (celui du CRM) et la version de PHP du serveur de production.
2. Le serveur d'hébergement et le nom de domaine (par exemple `tickets.<domaine-entreprise>`).
3. Les catégories et sous-catégories initiales : à reprendre de l'Excel du tuteur.
4. Faut-il un rôle « lecteur » pour d'autres personnes que le patron ?
5. Les guides touristiques auront-ils eux aussi un formulaire de demande (service « Guides ») dès la V1 ?
6. Le compte GitHub qui porte le dépôt : idéalement une organisation de l'entreprise plutôt qu'un compte personnel.

## 18. Précisions apportées pendant le développement

### 18.1 Lot 1 — décisions validées par Tom (10/12/2026)

1. **SGBD :** MySQL 8 (réponse à la question ouverte n° 1, à confirmer avec le CRM de production).
2. **Refus :** `PATCH /tickets/{ref}` et `PATCH /tickets/{ref}/position` acceptent un champ `commentaire_refus`,
   obligatoire quand le statut passe à `refuse`. L'API crée le commentaire public et change le statut dans la même transaction.
3. **Estimation :** « pas de 0,5 » signifie que l'estimation est un multiple de 0,5 h (0,5, 1, 1,5…). Toute autre valeur est refusée (422).
4. **Commentaire d'un service :** le service peut envoyer `auteur_nom` (le nom du demandeur qui écrit).
   À défaut, l'API reprend `demandeur_nom` du ticket, puis le nom du service.

### 18.2 Lot 1 — choix techniques à valider avec le tuteur

1. **Version de PHP :** le code reste compatible PHP 8.3 (plateforme Composer figée sur 8.3, Pest 4).
2. **Suppression d'un commentaire :** route ajoutée `DELETE /tickets/{ref}/commentaires/{id}` (admin), nécessaire pour la règle du § 6.6.
3. **`DELETE /applications/{code}` et `DELETE /categories/{id}`** désactivent (`active = false`) au lieu de supprimer :
   des tickets peuvent y être rattachés. *Remplacé le 10/12/2026 par le § 18.6, point 3.*
4. **Code et préfixe d'une application** non modifiables après création : le code sert d'identifiant dans les URL,
   et changer le préfixe pourrait recréer une référence déjà attribuée.
5. **Position dans le Kanban :** `position` est la valeur que prend le ticket dans la colonne cible ; les tickets de
   cette colonne situés à cette position ou au-delà sont décalés d'un cran. Pour déposer une carte devant une autre,
   le front envoie la position de cette autre carte (fonctionne même quand le Kanban est filtré).
   Un ticket créé ou qui change de statut par `PATCH /tickets/{ref}` va en bas de sa colonne.
6. **Historique :** la `position` (ordre visuel) et `termine_le` (déduit du statut) ne sont pas historisés.
   Les valeurs sont enregistrées lisibles : code de l'application, « Catégorie › Sous-catégorie », nom de l'assigné.
   Pour un commentaire, la ligne indique sa visibilité ; pour une suppression de commentaire, son texte.
7. **Auteur « service » :** `createur_id` et `auteur_id` contiennent l'id de la clé d'API ; `auteur_nom` vaut « Service <nom> ».
8. **Changement d'application :** si la catégorie actuelle n'appartient pas à la nouvelle application, l'API répond 422 :
   il faut envoyer une nouvelle catégorie (ou `categorie_id: null`) dans la même requête.
9. **Filtres de la liste :** `assigne=aucun` renvoie les tickets non assignés ; `categorie` inclut les sous-catégories ;
   les filtres multiples s'écrivent `statut=a_faire,en_cours` ou `statut[]=a_faire&statut[]=en_cours`.
10. **Payloads :** l'application est désignée par son code (`"application": "CRM"`), la catégorie et l'assigné par leur id
    (`categorie_id`, `assigne_id`). La réponse à un service qui crée un ticket est réduite à `reference`, `statut`,
    `statut_public` et `created_at` (§ 8.4).
11. **Vue publique :** les commentaires de l'équipe sont signés « Équipe », ceux du demandeur portent son nom.
    Le détail d'une demande ajoute la description. La liste est paginée comme les autres.

### 18.3 Lot 2 — ajouts et décisions de l'interface équipe (10/12/2026)

Validés par Tom :

1. **Code du front en français** (noms de composants, de stores et de fonctions), comme le reste du projet.
2. **Menu conforme au § 12.0** : « Espace équipe » (Kanban, Liste, Statistiques) puis « Administration »
   (Paramètres, visible des admins seulement). Le bloc « Côté utilisateurs CRM » des maquettes n'est pas repris :
   ces écrans vivent dans le CRM (lot 5).
3. **Quatre ajouts à l'API** pour l'interface :
   - `GET /utilisateurs` : membres actifs de l'équipe (`id`, `nom`, `initiales`), pour les listes « Assigné »
     (réservé à l'équipe) ;
   - filtre `termine_depuis=AAAA-MM-JJ` sur `GET /tickets` : les colonnes Fait et Refusé du Kanban n'affichent
     que les 30 derniers jours, avec un bouton « Voir tout » ;
   - `meta.estimation_heures` dans la réponse de `GET /tickets` : somme des estimations de tous les tickets filtrés
     (pas seulement de la page), pour les en-têtes « X h estimées » ;
   - tris liés `application`, `categorie` (par la catégorie parente puis la sous-catégorie), `assigne`
     et `demandeur`, pour le regroupement de la liste.

Choix techniques à valider avec le tuteur :

4. **Limite de débit de l'équipe :** le § 8.2 fixe 60 requêtes par minute *par jeton* pour les services.
   L'interface de l'équipe (session) charge le Kanban en une requête par colonne et dépassait cette limite :
   elle a sa propre limite, 600 requêtes par minute et par utilisateur (`API_RATE_LIMIT_EQUIPE`).
   Les requêtes non authentifiées restent limitées à 60 par minute et par adresse IP.
5. **Demandeur d'un ticket créé par l'équipe :** pré-rempli avec le nom de la personne qui le crée (modifiable).
6. **Bouton d'action principal du détail** selon le statut : « Passer à faire » (À trier), « Démarrer » (À faire),
   « Passer en test » (En cours), « Marquer comme fait » (En test), « Rouvrir » (Fait, Refusé → À faire).
7. **Refus par glisser-déposer :** déposer une carte dans « Refusé » ouvre une fenêtre qui demande le commentaire
   public ; « Annuler » remet la carte à sa place. Tout déplacement est affiché tout de suite, puis annulé avec
   un message si l'API le refuse.
8. **Préférences de la liste :** filtres, tri, regroupement et colonnes masquées sont dans l'URL (lien partageable)
   et mémorisés dans le navigateur (`localStorage`), sauf la recherche et la page.
9. **Bouton « Exporter Excel »** présent mais désactivé jusqu'au lot 3.
10. **En-têtes de sécurité** (`X-Content-Type-Options`, `Referrer-Policy`, `X-Frame-Options`) posés par le serveur
    de développement ; la politique CSP complète sera posée par le serveur de production au lot 6.

### 18.4 Lot 3 — export et statistiques (10/12/2026)

Validés par Tom :

1. **Colonnes de l'export :** l'export reprend les colonnes affichées dans la liste (comme l'annonce la maquette),
   au moyen du paramètre `colonnes` de `GET /export.xlsx`. La référence et le titre sont toujours présents, et
   l'ordre est celui du § 11. La colonne « Catégorie » de la liste donne les deux colonnes « Catégorie » et
   « Sous-catégorie » du § 11. Sans `colonnes` (appel direct à l'API), le fichier contient les 16 colonnes du § 11.
2. **Sélecteur de période :** 3, 6 (par défaut) ou 12 derniers mois, année en cours, ou période personnalisée
   (dates du / au). La période et l'application choisies sont conservées dans l'URL.
3. **Export PDF et envoi mensuel par e-mail :** boutons non affichés ; à faire en fin de projet si le temps le permet.
4. **Série « Terminés » de l'histogramme :** tickets `fait` uniquement, comme la tuile « Terminés ce mois-ci ».

Choix techniques à valider avec le tuteur :

5. **Indicateurs et période :** seuls le délai moyen et l'histogramme dépendent de la période choisie. Tickets ouverts,
   temps restant, répartition et plus anciens décrivent la situation actuelle ; « Terminés ce mois-ci » porte
   toujours sur le mois en cours. Le filtre par application s'applique à tout.
6. **Mois et dates à l'heure de Paris** (`TICKETS_FUSEAU`) : un ticket créé le 1er à 0 h 30 compte pour ce mois,
   même s'il est enregistré la veille en UTC. Les dates de l'export sont de vraies dates Excel (format
   `jj/mm/aaaa hh:mm`), l'estimation un nombre.
7. **Période :** 36 mois au plus. « Délai moyen » vaut `null` (affiché « — ») s'il n'y a aucun ticket fait sur la période.
   « Ouvert depuis » est compté en jours entiers depuis la création.
8. **Répartition :** les barres représentent la part des tickets ouverts. Toutes les applications actives sont
   listées (même à 0), ainsi que les applications désactivées qui ont encore des tickets ouverts.
9. **Accès :** export et statistiques sont réservés à l'équipe (lecteur compris) ; un service reçoit 403.
10. **Données de démonstration :** en local, `DemoHistoriqueSeeder` ajoute des tickets antidatés sur 6 mois.


### 18.5 Lot 4 — services, webhooks et administration (10/12/2026)

Validés par Tom :

1. **Secret des webhooks :** généré par le serveur (64 caractères hexadécimaux), affiché une seule fois à la
   création ou à la régénération, puis stocké chiffré (la colonne `secret` passe en `text`, le chiffré étant plus long).
   Il ne figure jamais dans les réponses de l'API ensuite.
2. **Nouvelles tentatives :** 6 envois au plus, soit l'envoi initial et 5 reprises après 1 min, 5 min, 30 min, 2 h
   et 6 h. Un envoi réussit sur une réponse 2xx dans un délai de 10 s ; les redirections ne sont pas suivies.
3. **Comptes :** l'admin ne saisit pas de mot de passe. Un mot de passe de 16 caractères est généré et affiché
   une seule fois (création et réinitialisation). Chacun change le sien dans « Mon mot de passe »
   (`PUT /auth/mot-de-passe` : mot de passe actuel, 12 caractères au moins, différent de l'actuel).
4. **URL des webhooks :** HTTPS obligatoire, HTTP accepté seulement en environnement `local`
   (`WEBHOOKS_HTTP_AUTORISE` pour forcer l'un ou l'autre).

Choix techniques à valider avec le tuteur :

5. **Garde-fous des admins :** un admin ne peut ni se désactiver ni changer son propre rôle, et la dernière
   personne admin active ne peut pas être rétrogradée ni désactivée. Désactiver un compte ferme ses sessions.
6. **Pas de suppression des comptes et des services :** `DELETE /admin/utilisateurs/{id}` et
   `DELETE /admin/services/{id}` les désactivent, pour garder l'historique et la source des tickets. Un service
   désactivé ne peut plus appeler l'API et ses webhooks ne reçoivent plus rien. Un webhook, lui, se supprime
   avec son journal. Une clé d'API se révoque (suppression du jeton).
7. **Destinataires :** un webhook sans service reçoit les événements de tous les tickets. Un webhook rattaché
   à un service ne reçoit que les tickets de la source de ce service.
8. **Charge utile** `{ evenement, date, data }`. `data` contient toujours `reference`, `source`,
   `demandeur_externe_id`, `statut` et `statut_public`.
   - `ticket.cree` ajoute `application`, `titre`, `type` et `created_at`.
   - `ticket.statut_change` ajoute `ancien_statut` et `ancien_statut_public`.
   - `commentaire.public_ajoute` ajoute le commentaire, signé « Équipe » s'il vient d'un membre (§ 7).

   Signature : en-tête `X-Tickets-Signature: sha256=<HMAC-SHA256 du corps brut>`. L'événement est aussi
   dans l'en-tête `X-Tickets-Evenement`.
9. **Journal :** chaque envoi est une livraison (état livrée, en attente ou échec, code HTTP, nombre de
   tentatives, dernière erreur, charge utile). « Renvoyer » crée une nouvelle livraison avec la même charge
   utile, plutôt que de modifier l'ancienne ; c'est impossible si le webhook est désactivé.
10. **Stockage JSON :** MySQL réordonne les clés des colonnes JSON. La charge utile relue peut donc avoir ses clés
    dans un autre ordre ; la signature porte sur le corps réellement envoyé.

### 18.6 Ajouts demandés après le lot 4 (10/12/2026)

1. **Poubelle du Kanban :** pendant qu'une carte est glissée, une poubelle apparaît en bas à gauche de l'écran.
   Y déposer la carte ouvre une confirmation : « Supprimer » fait la suppression logique (`DELETE /tickets/{ref}`,
   § 6.7), « Annuler » remet la carte à sa place. La poubelle n'est affichée qu'aux admins, seuls autorisés à
   supprimer un ticket.
2. **Barre latérale repliable :** chaque entrée a une icône. Une languette sur le bord droit de la barre, en haut,
   la replie (72 px, icônes seules, libellé en infobulle) ou la déplie ; le contenu prend la place libérée.
   Le choix est retenu dans le navigateur. La barre reste visible pendant le défilement de la page. Sur mobile,
   elle reste au-dessus du contenu, sans repli.
3. **Suppression des applications et des catégories :** `DELETE /applications/{code}` et `DELETE /categories/{id}`
   suppriment définitivement l'élément, avec ses catégories ou sous-catégories, **s'il n'a jamais servi** : aucun
   ticket (même supprimé) n'y est rattaché, et, pour une application, aucun service ne l'a comme application par
   défaut. Sinon, l'API répond 422 avec un message qui invite à la désactiver (`PATCH` avec `active: false`).
   L'historique enregistre des libellés et non des identifiants : une suppression ne le modifie pas.
4. **Types de ticket gérés dans l'administration :** la liste fixe du § 6.4 devient la table `types_ticket`
   (`code`, `libelle`, `couleur` #RRGGBB, `ordre`, `active`), qui démarre avec `bug`, `amelioration` et `nouveaute`.
   `tickets.type` reste le **code** du type (clé étrangère) : l'API, les webhooks et l'historique sont inchangés.
   - Routes `GET /types` (équipe et services) ; `POST`, `PATCH /types/{code}` et `DELETE /types/{code}` (admins).
   - Le code n'est pas modifiable. Un type désactivé n'est plus proposé pour un nouveau ticket, mais reste valable
     sur les tickets qui l'ont déjà.
   - Un type ne se supprime que s'il n'a jamais servi : aucun ticket (même supprimé) et aucune ligne d'historique.
   - La couleur sert au badge (fond clair et texte foncé calculés) et aux barres des statistiques, où les types
     désactivés qui ont encore des tickets ouverts restent listés.
5. **Noms des comptes de départ :** le seeder crée « Benjamin Planton » (tuteur) et « Frédéric Larzinière » (patron).
