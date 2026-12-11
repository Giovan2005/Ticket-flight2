# Rôles et permissions — Ticketo

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Voir l'accueil et rechercher les départs publiés | Oui | Oui | Oui | Oui |
| Créer une réservation et consulter ses billets | Non | Oui | Oui | Oui |
| Consulter ses propres réservations | Non | Oui | Oui | Oui |
| Gérer trajets et départs | Non | Non | Oui | Oui |
| Gérer les dossiers passagers/contacts | Non | Non | Oui | Oui |
| Consulter toutes les réservations | Non | Non | Oui | Oui |
| Confirmer manuellement un paiement | Non | Non | Oui | Oui |
| Annuler ses réservations en attente/non payées | Non | Oui | Oui | Oui |
| Annuler toute réservation | Non | Non | Oui | Oui |
| Modifier son profil et son mot de passe | Non | Oui | Oui | Oui |
| Gérer les comptes et attribuer les rôles | Non | Non | Non | Oui |
| Consulter le journal d'audit | Non | Non | Non | Oui |

Un visiteur peut consulter les départs, mais doit se connecter pour réserver. L'inscription attribue le rôle `user` côté serveur ; le rôle n'est jamais accepté depuis le formulaire. Les gestionnaires et administrateurs peuvent consulter les réservations de tous les utilisateurs. Les utilisateurs sont limités à leurs propres réservations et billets : une ressource hors de leur périmètre est masquée avec une réponse 404.

Les contrôles d'accès sont appliqués par les routes côté serveur ; masquer un lien dans la navigation n'est pas une protection. Une action interdite au rôle reçoit une réponse 403.

## Règles des réservations

- Une réservation regroupe de 1 à 8 voyageurs ; chaque billet conserve le nom du voyageur et le tarif du moment.
- La capacité est consommée par les réservations `pending` et `confirmed`. Aucun siège numéroté n'est attribué.
- Une réservation créée est `pending` et `unpaid`. Un gestionnaire ou administrateur peut confirmer le paiement manuellement, ce qui passe la réservation à `confirmed` et `paid`.
- Un utilisateur peut annuler une réservation encore `pending` et `unpaid`. Un gestionnaire ou administrateur peut annuler une réservation en attente ou confirmée. L'historique est conservé et la capacité est libérée.
- Aucun remboursement n'est déclenché automatiquement ; tout remboursement éventuel reste manuel.

Les modifications de trajets/départs et les opérations sur les dossiers passagers sont réservées aux gestionnaires et administrateurs. Les clés étrangères empêchent de supprimer les trajets, contacts ou réservations référencés lorsque cela détruirait l'historique.
