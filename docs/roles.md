# Rôles et permissions

Contexte retenu provisoirement : gestion commerciale. La matrice ci-dessous est la proposition de Misaina à faire relire par le partenaire.

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Voir l'accueil, se connecter, s'inscrire | Oui | Oui | Oui | Oui |
| Consulter les clients actifs | Non | Oui | Oui | Oui |
| Créer/modifier/archiver des clients | Non | Non | Oui | Oui |
| Consulter les produits et catégories actifs | Non | Oui | Oui | Oui |
| Créer/modifier/archiver produits et catégories | Non | Non | Oui | Oui |
| Créer une commande pour un client existant | Non | Oui | Oui | Oui |
| Consulter ses propres commandes | Non | Oui | Oui | Oui |
| Consulter toutes les commandes | Non | Non | Oui | Oui |
| Modifier/annuler une commande | Non | Non | Oui | Oui |
| Gérer son profil et son mot de passe | Non | Oui | Oui | Oui |
| Gérer les comptes et attribuer les rôles | Non | Non | Non | Oui |
| Consulter le journal d'audit | Non | Non | Non | Oui |
| Restaurer un élément archivé | Non | Non | Oui | Oui |
| Purger définitivement un élément | Non | Non | Non | Oui |

Le visiteur est une personne non authentifiée ; il n'est pas stocké comme rôle dans `users`. Les utilisateurs voient uniquement les commandes dont `created_by` correspond à leur identifiant. Les gestionnaires et administrateurs peuvent consulter toutes les commandes. Les données de catalogue sont partagées, mais seules les commandes et profils sont limités par propriétaire.

Les contrôles doivent être faits côté serveur pour chaque route et chaque action POST. Une requête visant une ressource hors du périmètre de l'utilisateur répond comme une ressource introuvable (`404`) ; une action interdite à son rôle répond `403`. L'inscription attribue toujours `user` et ne lit jamais le rôle depuis le formulaire.

La suppression des clients et produits est logique (`deleted_at`) pour préserver les commandes. Une commande référencée empêche la suppression définitive du client ou du produit (`RESTRICT`). Les lignes sont supprimées avec leur commande (`CASCADE`). Cette proposition reste à faire valider par le partenaire.
