# API Tickets (Laravel)

Voir le [README principal](../README.md) pour l'installation, les tests et la configuration,
et le [cahier des charges](../CAHIER_DES_CHARGES.md) pour les règles métier.

Organisation du code :

- `app/Actions` : logique métier (`CreerTicket`, `ModifierTicket`, `DeplacerTicket`, `AjouterCommentaire`…)
- `app/Services` : `GenerateurReference`, `JournalHistorique` (seul point d'écriture de l'historique),
  `TransitionStatut`, `FiltreTickets`
- `app/Http/Requests` : validation (Form Requests) ; `app/Http/Resources` : réponses (API Resources)
- `app/Policies` : droits (rôles de l'équipe et abilities des jetons)
- `app/Enums` : statuts, types, priorités, rôles, abilities
- `tests/` : tests Pest (règles du § 6 et chaque route du § 8.3)
