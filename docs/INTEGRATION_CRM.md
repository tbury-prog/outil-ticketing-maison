# Intégrer le ticketing dans le CRM : fiche de reprise

> Document de passation, écrit le 10/12/2026.
> Lecteurs : Tom, et l'assistant IA qui l'aidera à intégrer le ticketing dans les dépôts NegoCRM.
> À lire en entier avant toute action.

---

## 0. Consignes pour l'assistant IA

1. **Tom écrit le module, tu l'aides.** La raison de ce projet est de supprimer une dépendance à l'IA (§ 1).
   Ne produis pas de gros blocs de code d'un coup. Avance par petites étapes, explique chaque choix,
   et attends que Tom ait compris et validé avant de passer à la suite.
2. **Les règles des dépôts du CRM priment sur ce document** : lis d'abord `C:\laragon\www\CLAUDE.md`, puis le
   `CLAUDE.md` de `nego_crm_api` et celui de `nego_crm_app`. En résumé, d'après ces fichiers (à vérifier) :
   - réponses en français, mais **code, noms et commentaires en anglais** ; messages de commit en français ;
   - **tu ne commites jamais**, c'est Tom qui le fait ;
   - **Tom choisit les noms** (classes, tables, routes) : propose des options, n'impose rien ;
   - quand Tom écrit « regarde », « analyse » ou « vérifie », donne des constats et une proposition, **sans modifier de fichier** ;
   - les décisions métier (qui voit quoi) se **signalent au tuteur**, elles ne se tranchent pas ;
   - après une modification de l'API : `php artisan test`, et donner le résultat ;
   - aucun appel externe réel dans les tests (`Http::fake()`), car le `.env` contient de vrais identifiants.
3. **Ce document décrit le QUOI, pas le COMMENT.** Les noms français ci-dessous (`tickets`, `statut`, `a_faire`…)
   sont ceux du prototype. Dans le CRM, ils seront traduits selon ses conventions (anglais, préfixe de tables
   `negocrm_`…). Propose une traduction à Tom avant de créer quoi que ce soit.
4. En cas de doute ou de contradiction, **pose la question** au lieu d'inventer.

---

## 1. Contexte et décision

**Équipe :**
- **Tom Bury** (alternant) développe le **CRM** NegoCRM.
- **Benjamin Planton** (le tuteur) développe les **guides touristiques**, leurs interfaces de gestion et l'**API de liaison**.
- **Frédéric Larzinière** (le patron) consulte les statistiques.

**Problème de départ :**
- Les demandes (bugs, améliorations) passaient par Google Chat, un gros fichier Excel tenu par le tuteur, et des
  messages directs des utilisateurs du CRM au tuteur.
- Résultat : pas d'historique, des pertes d'information, aucun statut, aucune statistique pour la direction.

**Ce qui a été fait :**
- Après avoir écarté plusieurs outils open source (Plane, OpenProject, Redmine, Kanboard, Vikunja : voir le
  § 3 du cahier des charges), un outil de ticketing **séparé** a été développé entièrement par IA.
- C'est une API Laravel et une interface Vue, dans le dépôt `outil-ticketing-maison`.
- Le résultat fonctionne et il est testé.

**Décision de l'équipe :**

> « Le résultat est satisfaisant, mais cela crée une hyper-dépendance à l'IA pour maintenir ce projet. L'objectif
> serait donc d'intégrer l'outil directement dans le CRM afin d'hériter de nos connaissances et des choix
> techniques déjà pris. »

**Comment s'en servir :**
- Le prototype sert de **référence fonctionnelle** : ses règles et ses écrans ont été validés à l'usage.
- Il ne sert **pas** de code à copier. On réécrit dans le CRM, avec les conventions du CRM, en comprenant chaque morceau.

---

## 2. Où trouver le prototype

| Quoi | Où |
|---|---|
| Dépôt local | `C:\Users\tombury\Documents\outil-ticketing-maison` |
| Branche la plus complète | `types-personnalisables` (locale, contient tout). `main` sur GitHub est en retard de 4 fonctionnalités. |
| Cahier des charges | `CAHIER_DES_CHARGES.md` : règles métier (§ 6), modèle (§ 7), API (§ 8), écrans (§ 12), décisions prises en cours de route (§ 18). **C'est la source la plus précieuse.** |
| Maquettes | `docs/maquettes/` : Kanban, Liste + export, Détail d'un ticket, Statistiques. Les maquettes 05 (« Faire une demande ») et 06 (« Mes demandes ») **n'existent pas en image** : seule leur description au § 12.5 et au § 12.6 fait foi. |
| Backend de référence | `api/app/` (Laravel 13, PHP 8.3) : voir la carte au § 9 |
| Frontend de référence | `front/src/` (Vue 3 en Composition API). **Attention : le CRM est en Options API.** |
| Lancer le prototype | `README.md` (Docker : API sur `localhost:8000`, front Vite sur `localhost:5173`) |

---

## 3. Ce qui change en passant dans le CRM

L'intégration supprime une grande partie du prototype.

| Dans le prototype | Dans le CRM |
|---|---|
| Table `utilisateurs` et rôles `admin` / `membre` / `lecteur` | **Les comptes et le système de droits du CRM.** Seule question : qui a quel droit sur le module (voir § 8). |
| Connexion séparée et « Mon mot de passe » | **Inutiles.** |
| `services`, clés d'API (Sanctum + abilities), `CreerJeton` | **Inutiles** : le formulaire « Faire une demande » est un écran du CRM, et l'utilisateur est déjà connecté. |
| Webhooks, `webhook_livraisons`, signature HMAC, nouvelles tentatives | **Inutiles** : pour notifier l'utilisateur, on écoute directement les événements Laravel du module (§ 7). |
| `source`, `demandeur_externe_id`, `demandeur_nom`, `demandeur_email` | **Une clé étrangère vers l'utilisateur CRM** qui a fait la demande. Garder éventuellement un nom libre pour les demandes saisies par l'équipe pour quelqu'un d'autre (à décider). |
| `createur_type` / `auteur_type` (utilisateur ou service) | **Un `user_id`** du CRM. |
| Vue publique `/demandeurs/{source}/{id}/tickets` | « Mes demandes » = les tickets dont l'utilisateur connecté est le demandeur, **projetés en vue publique** (§ 5.4). |
| Docker, HTTPS, sauvegardes, CORS, limite de débit (lot 6) | **Ceux du CRM.** |
| Écrans d'administration Utilisateurs, Services, Webhooks | **Inutiles.** Restent : Applications et catégories, et éventuellement Types de ticket. |

**Ce qui reste à faire :**
- les tickets avec leurs règles ;
- les applications et les catégories ;
- les commentaires et l'historique ;
- le Kanban, la liste et le détail d'un ticket ;
- « Faire une demande » et « Mes demandes » ;
- les notifications ;
- puis, plus tard : statistiques, export Excel et types personnalisables.

---

## 4. Périmètre conseillé

**V1, l'essentiel :**
1. Modèle de données et numérotation des références.
2. Créer, modifier et supprimer (logiquement) un ticket, avec un historique automatique.
3. Statuts : transitions, refus avec commentaire public obligatoire, réouverture.
4. Commentaires internes et publics.
5. Écrans de l'équipe : liste, détail, Kanban avec glisser-déposer.
6. Écrans des utilisateurs : « Faire une demande » et « Mes demandes ».
7. Notification de l'utilisateur quand le statut change ou quand l'équipe lui répond publiquement.
8. Administration des applications et des catégories.

**Ensuite, si le besoin se confirme :**
- statistiques pour le patron (§ 10 du cahier) ;
- export Excel (§ 11) ;
- types de ticket gérés dans l'administration (§ 18.6, point 4) ;
- poubelle du Kanban ;
- reprise de l'Excel du tuteur (import CSV ponctuel).

---

## 5. Règles métier à reprendre

Ce sont les règles validées. Les références entre parenthèses renvoient au cahier des charges.

### 5.1 Statuts internes (§ 6.1)

Ils sont donnés dans l'ordre des colonnes du Kanban.

| Code | Libellé | Couleur | Groupe |
|---|---|---|---|
| `a_trier` | À trier | `#6B7280` | ouvert |
| `a_faire` | À faire | `#2563EB` | ouvert |
| `en_cours` | En cours | `#D97706` | ouvert |
| `en_test` | En test | `#7C3AED` | ouvert |
| `fait` | Fait | `#059669` | fermé |
| `refuse` | Refusé | `#DC2626` | fermé |

**Statut à la création :**
- Une demande faite par un utilisateur (« Faire une demande ») arrive **toujours** en `a_trier`.
- Un ticket créé par l'équipe arrive en `a_faire` par défaut, mais ce statut est modifiable à la création.

**Changements de statut :**
- **Toutes les transitions sont permises** : il n'y a pas de workflow imposé.
- Passer à `fait` ou `refuse` met `termine_le` à maintenant. Rouvrir le ticket (repasser à un statut ouvert) remet `termine_le` à null.
- **Passer à `refuse` exige un commentaire public** qui explique le refus au demandeur. Ce commentaire est créé dans la **même transaction** que le changement de statut (§ 18.1, point 2).

**Bouton d'action principal du détail**, selon le statut (§ 18.3, point 6) :

| Statut actuel | Bouton |
|---|---|
| À trier | Passer à faire |
| À faire | Démarrer |
| En cours | Passer en test |
| En test | Marquer comme fait |
| Fait, Refusé | Rouvrir (le ticket repasse à faire) |

### 5.2 Statuts publics, vus par le demandeur (§ 6.2)

| Interne | Public | Étape (0 à 3) | Couleur de la pilule |
|---|---|---|---|
| `a_trier` | Reçue (`recue`) | 0 | gris |
| `a_faire` | Prise en compte (`prise_en_compte`) | 1 | bleu |
| `en_cours`, `en_test` | En cours (`en_cours`) | 2 | ambre |
| `fait` | Livrée (`livree`) | 3 | vert |
| `refuse` | Non retenue (`non_retenue`) | 1 | rouge |

Le demandeur **ne voit jamais** les statuts internes. Une demande « Livrée » ou « Non retenue » est terminée.

### 5.3 Référence d'un ticket (§ 6.3)

- **Format :** `PREFIXE-NUMERO`, par exemple `CRM-40`, `GUI-17` ou `API-12`. Le préfixe est celui de l'**application** du ticket.
- **Numérotation :** séquentielle par application, **sans trou**, et sûre quand deux tickets sont créés au même moment.
  - Le prototype garde un compteur `dernier_numero` dans la table des applications.
  - Il verrouille la ligne de l'application (`lockForUpdate`) dans la transaction de création, puis incrémente ce compteur.
  - Si la création échoue, la transaction est annulée et le compteur revient en arrière.
  - Voir `api/app/Services/GenerateurReference.php`.
- **Identifiant public :** la référence apparaît dans les URL et à l'écran. Avec l'`id` interne, il n'y a pas de numéro visible.
- **Changement d'application :** le ticket **garde sa référence**.
- **Applications :** le code et le préfixe ne sont plus modifiables après la création (§ 18.2, point 4).

### 5.4 Champs d'un ticket (§ 6.4 et § 7)

**Champs saisis :**
- **Titre :** obligatoire, 200 caractères au maximum.
- **Description :** **texte simple** ; les retours à la ligne sont conservés à l'affichage.
- **Type :** `bug` (Bug), `amelioration` (Amélioration) ou `nouveaute` (Nouvelle fonctionnalité). Dans le prototype, la liste est devenue paramétrable (table `types_ticket`) ; en V1 dans le CRM, une liste fixe suffit.
- **Priorité :** `basse`, `normale` (par défaut) ou `haute`. Dans « Faire une demande », la question « Est-ce que ça vous bloque ? » donne la priorité :
  - « Non, c'est un confort » → `basse` ;
  - « Ça me ralentit » → `normale` ;
  - « Je suis bloqué » → `haute`.
- **Estimation :** en heures, facultative, **multiple de 0,5** (0,5, 1, 1,5…). Toute autre valeur est refusée (§ 18.1, point 3). Vide, elle s'affiche « à estimer ».
- **Catégorie :** facultative.
  - Deux niveaux au maximum (catégorie › sous-catégorie), rattachés à une application.
  - La catégorie doit appartenir à l'application du ticket. Changer d'application avec une catégorie incompatible est refusé : il faut envoyer une nouvelle catégorie, ou aucune, dans la même modification (§ 18.2, point 8).
- **Assigné :** facultatif, un membre de l'équipe.

**Champs gérés par l'application :**
- **Demandeur :** l'utilisateur CRM qui a fait la demande. Pour un ticket créé par l'équipe, le prototype pré-remplit le nom de la personne qui le crée.
- **Position :** l'ordre de la carte dans sa colonne du Kanban (§ 5.8).

**Valeurs désactivées :** une application, une catégorie ou un type désactivé n'est plus proposé pour un nouveau ticket, mais il **reste valable sur les tickets qui l'ont déjà**.

### 5.5 Historique (§ 6.5 et § 18.2, point 6)

**Ce qui est enregistré :**
- **Chaque modification** d'un champ crée une ligne : auteur, champ, ancienne valeur, nouvelle valeur, date.
- C'est aussi le cas de la création, de chaque commentaire (avec sa visibilité), de la suppression d'un commentaire (avec son texte) et de la suppression du ticket.

**Règles :**
- **Lecture seule** : l'historique n'est jamais modifié ni supprimé.
- **Valeurs lisibles** : le code de l'application, « Catégorie › Sous-catégorie », le nom de l'assigné. Elles restent compréhensibles même si l'élément est renommé ou supprimé plus tard.
- **Champs non historisés** : `position` (l'ordre visuel) et `termine_le` (déduit du statut).
- **Écriture centralisée** : à un seul endroit, jamais à la main dans les contrôleurs. Voir `api/app/Services/JournalHistorique.php`.
- **Affichage :** une phrase par ligne, par exemple « 27/11 09:05 — Tom B. a changé le statut : À faire → En cours ». Voir `front/src/domaine/historique.ts`.

### 5.6 Commentaires (§ 6.6)

- **Visibilité :**
  - `interne` (par défaut) : seule l'équipe le voit ;
  - `publique` : le demandeur le voit aussi.
- **Réponse du demandeur :** un commentaire ajouté par lui depuis « Mes demandes » est toujours public.
- **Signature dans la vue publique :** les commentaires de l'équipe sont signés **« Équipe »**, ceux du demandeur portent son nom (§ 18.2, point 11).
- **Modification et suppression :**
  - un commentaire n'est **pas modifiable** ;
  - un admin peut le supprimer (suppression logique), et cette suppression est historisée.

### 5.7 Suppression d'un ticket (§ 6.7)

- **Suppression logique** (`deleted_at`), réservée aux admins.
- Un ticket supprimé disparaît des listes, du Kanban, des statistiques et des exports.
- **Applications et catégories :** on ne les supprime que si elles n'ont **jamais servi**, c'est-à-dire si aucun ticket ne les utilise, même un ticket supprimé. Sinon, on les **désactive** (§ 18.6, point 3).

### 5.8 Kanban : positions et glisser-déposer (§ 18.2, point 5, et § 18.3, point 7)

**Positions :**
- `position` est la valeur que prend le ticket dans la colonne cible. Les tickets de cette colonne dont la position est supérieure ou égale sont décalés d'un cran.
- Pour déposer une carte devant une autre, le front envoie la position de cette autre carte. Pour la déposer en bas, il envoie celle de la dernière carte + 1.
- Ce calcul reste juste même quand le Kanban est filtré. Voir `api/app/Actions/DeplacerTicket.php` et `positionCible()` dans `front/src/stores/kanban.ts`.
- Un ticket créé, ou dont le statut change par le formulaire, va en bas de sa colonne.

**Affichage :**
- **Mise à jour optimiste :** la carte bouge tout de suite. Si l'API refuse, tout revient en place avec un message.
- **Refus :** déposer une carte dans « Refusé » ouvre une fenêtre qui demande le commentaire public. « Annuler » remet la carte à sa place.
- **Colonnes fermées :** « Fait » et « Refusé » n'affichent que les 30 derniers jours, avec un bouton « Voir tout ».

### 5.9 « Faire une demande » et « Mes demandes » (§ 12.5 et § 12.6)

**« Faire une demande »** se trouve dans le menu du CRM. Le formulaire contient :
- « De quoi s'agit-il ? » : 3 cartes à choix unique (Un bug / Amélioration / Nouvelle fonction) ;
- Application concernée : CRM / Guides touristiques / Je ne sais pas. Avec « Je ne sais pas », le ticket va sur une application par défaut, que l'équipe corrige au tri ;
- Titre (obligatoire) et Description (obligatoire), avec un texte d'aide ;
- « Est-ce que ça vous bloque ? » : 3 boutons radio, qui donnent la priorité (§ 5.4) ;
- à droite, un panneau « Que se passe-t-il ensuite ? » : les 4 étapes publiques, avec une phrase d'explication chacune ;
- après l'envoi : une confirmation avec la référence et un lien vers « Mes demandes ».

**« Mes demandes »** :
- Un titre, un sous-titre et un bouton « + Faire une demande ».
- Des onglets « En cours (N) » et « Terminées (N) ».
- Une carte par demande, qui contient :
  - « Référence · Type · envoyée le … », puis le titre ;
  - la pilule du statut public ;
  - une barre d'avancement en 4 segments (Reçue → Prise en compte → En cours → Livrée), colorés jusqu'à l'étape atteinte ;
  - le dernier commentaire public, s'il y en a un, dans un encadré « Réponse de l'équipe ».

**Ce que la vue publique n'expose jamais :** les commentaires internes, l'assigné, l'estimation, la priorité ni l'historique (§ 8.4). C'est une **règle de droits** à vérifier côté backend, pas un simple masquage à l'écran.

### 5.10 Sécurité (§ 14)

- Descriptions et commentaires en **texte simple**, toujours échappés à l'affichage : **jamais de `v-html`**.
- **Droits vérifiés côté backend** à chaque appel : l'interface ne fait que masquer les boutons.
- Pas de requêtes N+1 sur la liste et le Kanban (chargement anticipé avec `with`). L'objectif est moins de 500 ms pour 5 000 tickets.

---

## 6. Modèle de données du prototype

Il est à traduire selon les conventions du CRM. Les tables `services`, `webhooks`, `webhook_livraisons` et
`utilisateurs` ne sont pas reprises (§ 3).

```
applications       id, code (unique, ex. CRM), nom, prefixe (unique, ex. CRM), dernier_numero, active, timestamps
categories         id, application_id, parent_id (null = catégorie), nom, ordre, active, timestamps
                   -- 2 niveaux au maximum : un parent ne peut pas avoir de parent
tickets            id, reference (unique), application_id, categorie_id null, titre, description null,
                   type, priorite, estimation_heures decimal(6,1) null, statut, position,
                   assigne_id null, [créateur], [demandeur], termine_le null, timestamps, deleted_at
                   -- index : (statut, application_id), (demandeur), (termine_le)
commentaires       id, ticket_id, [auteur], auteur_nom (figé), texte, visibilite (interne|publique), timestamps, deleted_at
historique         id, ticket_id, [auteur], auteur_nom (figé), action, champ null,
                   ancienne_valeur null, nouvelle_valeur null, created_at
types_ticket       (facultatif, plus tard) code, libelle, couleur #RRGGBB, ordre, active
```

`[créateur]`, `[demandeur]` et `[auteur]` deviennent des clés étrangères vers les utilisateurs du CRM. Les dates sont stockées en UTC.

Les applications de départ sont **CRM** (préfixe `CRM`), **Guides touristiques** (`GUIDES`, préfixe `GUI`) et
**API de liaison** (`API`, préfixe `API`). Les catégories initiales sont à reprendre de l'Excel du tuteur.

---

## 7. Notifications (remplacent les webhooks)

**Événements à émettre :**
- Dans le prototype, le module émet trois événements Laravel : `TicketCree`, `StatutChange` (avec l'ancien statut) et `CommentairePublicAjoute`.
- Dans le CRM, ces événements suffisent : un listener prévient le demandeur.

**Quand prévenir :**
- quand le **statut public** change (`StatutChange`). Un passage de `en_cours` à `en_test` ne change pas le statut public : il ne faut pas notifier ;
- quand l'équipe ajoute un **commentaire public** (`CommentairePublicAjoute`).

**Comment prévenir :** dans le CRM, avec son mécanisme existant (notifications, e-mail, rappels…).
**Ce mécanisme n'a pas été étudié** : regarde comment le CRM notifie aujourd'hui et propose à Tom, sans rien supposer.

---

## 8. Questions à poser avant de coder

1. **Droits dans le CRM :**
   - Qui voit le module équipe (Kanban, liste) ? Qui peut modifier ? Qui peut supprimer ?
   - Comment ces droits s'expriment-ils dans le système du CRM (droit `read` sur une ressource, `$fullAccessFields` / `$limitedAccessFields`, `viewMini`…) ?
   - Le patron doit lire et voir les stats, sans modifier.
2. **Qui peut faire une demande ?** Tous les utilisateurs du CRM ?
3. **Le tuteur** : a-t-il un compte CRM avec les bons droits ? Est-il d'accord pour suivre ses projets (guides, API de liaison) dans le CRM ? (Décision métier, à lui faire valider.)
4. **Les guides** doivent-ils pouvoir envoyer des demandes ? Si oui, via l'API du CRM qu'ils appellent déjà ? (Question ouverte n° 5 du cahier.)
5. **Demandeur** : faut-il pouvoir créer un ticket au nom d'une personne qui n'a pas de compte CRM (un nom libre) ?
6. **Noms** : traduction anglaise des tables, champs et statuts. Tom choisit.
7. **Notifications** : quel canal ? (§ 7)
8. **Ordre des étapes** : le découpage du § 10 convient-il ?

---

## 9. Carte du code de référence

Le prototype est à consulter pour une règle précise, pas à copier.

| Règle | Backend (`api/app/`) | Frontend (`front/src/`) |
|---|---|---|
| Création d'un ticket | `Actions/CreerTicket.php`, `Http/Requests/CreerTicketRequest.php` | `components/tickets/FormulaireTicket.vue` |
| Modification et historique | `Actions/ModifierTicket.php`, `Services/JournalHistorique.php` | `domaine/historique.ts` |
| Statuts, refus, `termine_le` | `Services/TransitionStatut.php`, `Enums/StatutTicket.php`, `Enums/StatutPublic.php` | `domaine/referentiel.ts`, `components/tickets/FenetreRefus.vue` |
| Référence | `Services/GenerateurReference.php` | — |
| Kanban et positions | `Actions/DeplacerTicket.php` | `stores/kanban.ts`, `views/KanbanVue.vue` |
| Liste, filtres, tris | `Services/FiltreTickets.php`, `Http/Requests/ListerTicketsRequest.php` | `views/ListeVue.vue`, `composables/etatListe.ts` |
| Détail d'un ticket | `Http/Resources/TicketResource.php` | `views/TicketVue.vue` |
| Commentaires | `Actions/AjouterCommentaire.php`, `Actions/SupprimerCommentaire.php` | `views/TicketVue.vue` |
| Vue publique (« Mes demandes ») | `Http/Resources/TicketPublicResource.php`, `Http/Controllers/Api/DemandeurController.php` | (à créer dans le CRM) |
| Catégorie cohérente avec l'application | `Http/Requests/ValideCategorieDuTicket.php` | — |
| Suppression des référentiels | `Services/SuppressionReferentiels.php` | `components/administration/OngletReferentiels.vue` |
| Statistiques (plus tard) | `Services/StatistiquesTickets.php` | `views/StatistiquesVue.vue` |
| Export Excel (plus tard) | `Exports/TicketsExport.php` | `api/tickets.ts` (`exporter`) |
| Événements (pour les notifications) | `Events/TicketCree.php`, `Events/StatutChange.php`, `Events/CommentairePublicAjoute.php` | — |
| Tests des règles | `api/tests/Feature/*.php` (Pest) : une bonne liste de cas à couvrir | `front/tests/` (Vitest) |

---

## 10. Découpage proposé, étape par étape

Chaque étape se termine par des tests verts et une démonstration à Tom.

1. **Modèle** : migrations des applications, catégories, tickets, commentaires et historique (§ 6). Seed des 3 applications. Tests de la contrainte « 2 niveaux de catégories ».
2. **Référence** : génération `PREFIXE-NUMERO` sûre en cas de créations simultanées. Tests : séquence, pas de trou en cas d'échec, référence gardée quand l'application change.
3. **Créer et modifier un ticket**, avec l'historique automatique et les droits. Tests de chaque champ historisé.
4. **Statuts** : transitions, `termine_le`, refus avec commentaire public dans la même transaction, réouverture.
5. **Commentaires** internes et publics, et suppression par un admin, historisée.
6. **Écran liste et écran détail**, côté équipe.
7. **Kanban** avec glisser-déposer, positions, mise à jour optimiste et fenêtre de refus.
8. **« Faire une demande »** : formulaire, ticket créé en `a_trier`, confirmation avec la référence.
9. **« Mes demandes »** : vue publique, onglets, barre d'avancement, réponse de l'équipe. Tests : aucun champ interne ne fuit.
10. **Notifications** au demandeur (§ 7).
11. **Administration** des applications et des catégories (désactiver, ou supprimer si jamais utilisée).
12. Plus tard : statistiques, export Excel, types personnalisables, import de l'Excel du tuteur.

Après chaque changement de comportement, proposer la mise à jour de la documentation (`nego_crm_doc` : manuel utilisateur et manuels techniques de l'API et de l'app).

---

## 11. Pièges déjà rencontrés dans le prototype

- **Création simultanée** : sans verrou sur le compteur de l'application, deux tickets peuvent recevoir la même référence.
- **Refus** : si le commentaire et le changement de statut ne sont pas dans la même transaction, on peut avoir un ticket refusé sans explication.
- **Kanban filtré** : calculer les positions à partir de l'index visuel donne de faux résultats. Envoyer la position de la carte voisine (§ 5.8).
- **Mise à jour optimiste** : si la liste est rechargée pendant une requête, mettre à jour l'objet cliqué ne change plus l'affichage. Il faut retrouver l'élément **par son id** dans la liste affichée.
- **Kanban et limite de débit** : le prototype charge une requête par colonne (6). Une limite trop basse bloque l'écran.
- **Mois des statistiques** : à calculer à l'heure de Paris, pas en UTC (un ticket créé le 1er à 0 h 30 compte pour ce mois).
- **Valeurs désactivées** : refuser une catégorie ou un type désactivé sur un *nouveau* ticket, mais l'accepter sur un ticket qui l'a déjà, sinon on ne peut plus modifier ce ticket.
- **Tests E2E du glisser-déposer (SortableJS)** : il faut des mouvements de souris de quelques pixels et une courte pause au-dessus de la cible.
