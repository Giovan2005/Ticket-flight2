# Note de recherche

Ces synthèses couvrent les choix techniques génériques. Les décisions métier restent à valider avec le binôme.

## Authentification

`password_hash()` stocke un hash adaptatif et inclut les paramètres nécessaires à sa vérification ; il ne faut pas fabriquer ni stocker de sel séparément. `password_verify()` compare le mot de passe soumis au hash et est conçue pour résister aux attaques temporelles. Les erreurs de connexion doivent rester génériques ; les tentatives répétées et leur limitation doivent faire l’objet d’une règle définie pour le projet.

Sans authentification multifacteur, OWASP recommande un minimum de 15 caractères. Le formulaire et le serveur appliquent ce seuil ; la limite de 72 octets évite la troncature bcrypt documentée par PHP.

Sources : [PHP: password_hash](https://www.php.net/manual/en/function.password-hash.php), [PHP: password_verify](https://www.php.net/manual/en/function.password-verify.php), [OWASP: Authentication Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html).

## Autorisation

L’authentification établit l’identité, mais ne donne pas automatiquement accès à toutes les actions. OWASP recommande d’appliquer les permissions côté serveur à chaque requête, avec refus par défaut et privilèges minimaux. Un identifiant de ressource fourni par le navigateur ne prouve pas que l’utilisateur peut accéder à cette ressource.

Les permissions concrètes des quatre rôles et les règles de propriété restent à décider ensemble ; aucune matrice métier ne peut être déduite des fichiers actuels.

Source : [OWASP: Authorization Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html).

## Modèle de données

Les clés étrangères permettent à la base de faire respecter les relations entre tables, mais SQLite exige que `PRAGMA foreign_keys = ON` soit activé pour chaque connexion. Les colonnes référencées doivent utiliser des types cohérents ; des index sur les clés étrangères enfant sont utiles pour les recherches et suppressions. Les relations et attributs métier doivent être validés avant de figer le schéma.

Source : [SQLite: Foreign Key Support](https://www.sqlite.org/foreignkeys.html).

## Listes, pagination et filtres

Les filtres se traduisent par des conditions de requête ; les valeurs fournies doivent être passées via des requêtes préparées. Une pagination SQLite utilise `LIMIT` et `OFFSET`, avec des valeurs numériques validées côté serveur. Un `ORDER BY` explicite avec une clé de départage stable est nécessaire, car sans ordre défini les lignes peuvent revenir dans n’importe quel ordre.

Sources : [SQLite: SELECT](https://www.sqlite.org/lang_select.html), [PHP: Prepared statements](https://www.php.net/manual/en/pdo.prepared-statements.php).

## Formulaires et validation

La validation doit être faite côté serveur, même si le navigateur valide aussi les champs. Vérifier le format et le sens des valeurs, les champs autorisés et leurs limites ; validation, autorisation, requêtes paramétrées et échappement de sortie répondent à des risques différents. Les contrôles doivent présenter des libellés ou instructions compréhensibles.

Sources : [OWASP: Input Validation Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html), [PHP: PDO prepared statements](https://www.php.net/manual/en/pdo.prepared-statements.php), [W3C: Labels or Instructions](https://www.w3.org/WAI/WCAG22/Understanding/labels-or-instructions.html).

## Suppression et données liées

SQLite propose notamment `RESTRICT`, qui refuse une suppression parent encore référencée, et `CASCADE`, qui supprime aussi les lignes enfants. Le choix dépend de la conservation attendue des commandes et de l’historique ; aucune règle n’est fixée tant que le binôme n’a pas décidé si la suppression est logique ou définitive.

Source : [SQLite: Foreign Key Support](https://www.sqlite.org/foreignkeys.html).

## Tableau de bord

Les indicateurs doivent être calculés à partir des mêmes données et filtres que les listes, avec des agrégats SQL explicites (`COUNT`, `SUM`, `GROUP BY`) et un comportement défini lorsque la période ne contient aucune ligne. Le tableau de bord est conditionnel au niveau choisi ; aucun indicateur métier ne peut être retenu avant le choix du contexte.

Source technique : [SQLite: SELECT](https://www.sqlite.org/lang_select.html). Les indicateurs métier restent à valider avec le binôme.

## Design et accessibilité

WCAG 2.2 niveau AA demande un contraste d’au moins 4,5:1 pour le texte courant et 3:1 pour le grand texte, sous les exceptions prévues par le critère. Les champs qui attendent une saisie doivent avoir un libellé ou une instruction permettant d’identifier la valeur attendue. Ces seuils sont des critères de vérification, pas une palette de couleurs imposée.

Sources : [W3C: Contrast Minimum](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html), [W3C: Labels or Instructions](https://www.w3.org/WAI/WCAG22/Understanding/labels-or-instructions.html).

## Sources consultées

- [PHP: password_hash](https://www.php.net/manual/en/function.password-hash.php)
- [PHP: password_verify](https://www.php.net/manual/en/function.password-verify.php)
- [PHP: Prepared statements](https://www.php.net/manual/en/pdo.prepared-statements.php)
- [OWASP: Authentication Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html)
- [OWASP: Authorization Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html)
- [OWASP: Cross-Site Request Forgery Prevention Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html)
- [OWASP: Input Validation Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html)
- [SQLite: Foreign Key Support](https://www.sqlite.org/foreignkeys.html)
- [SQLite: SELECT](https://www.sqlite.org/lang_select.html)
- [W3C: Contrast Minimum](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html)
- [W3C: Labels or Instructions](https://www.w3.org/WAI/WCAG22/Understanding/labels-or-instructions.html)
