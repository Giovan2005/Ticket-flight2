# Plan de travail en binôme — Ticketo sur GitHub

> Ce plan complète `todo-liste.md` (le code et les critères). Il répond à trois questions : **qui fait quoi**, **dans quels fichiers**, **comment on s'organise avec Git/GitHub sans se marcher dessus**.
> Les deux personnes sont appelées **A** (« Comptes & sécurité ») et **B** (« Tickets & pilotage »). Durée totale : **≈ 4 h 30**.

---

## 1. Les 5 règles d'or

1. **Personne ne pousse sur `main`.** Tout passe par une branche + une Pull Request (PR).
2. **Chacun a ses fichiers.** On ne modifie pas un fichier de l'autre sans le prévenir (voir §3).
3. **Une PR = une petite fonctionnalité** (≤ 1 h de travail, ≤ ~200 lignes). On merge souvent.
4. **L'autre relit toujours** avant de merger (revue croisée, checklist au §9).
5. **On resynchronise avant de commencer une tâche** : `git switch main && git pull --rebase`.

---

## 2. Répartition des 10 besoins

| Besoin | Sujet | Qui | Charge |
|---|---|---|---|
| 1 | Authentification | **A** | ●●●●○ |
| 2 | Autorisation | **A** | ●●○○○ |
| 7 | Suppression + corbeille | **A** | ●●●○○ |
| 9 | Profil et paramètres | **A** | ●●●○○ |
| 10 | Retour utilisateur | **A** | ●●○○○ |
| 3 | Navigation | **B** | ●●○○○ |
| 4 | Liste | **B** | ●●●●○ |
| 5 | Détail | **B** | ●●●○○ |
| 6 | Formulaire | **B** | ●●●○○ |
| 8 | Tableau de bord | **B** | ●●●○○ |

Total équilibré : **5 besoins chacun**, environ la même quantité de code et de tests.

### Contrats entre A et B (ce que chacun fournit à l'autre)

| A fournit à B | B fournit à A |
|---|---|
| Page `/login` et `/logout` fonctionnelles (PR #1, merge en premier) | Page `/tickets/@id` avec les liens « Modifier » et « Supprimer » |
| `require_login()` / `require_admin()` (déjà dans `helpers.php`) | `find_ticket()` et `validate_ticket()` (dans `ticket_lib.php`, créé en phase 0) |
| Zone de messages `_flash.php` (messages de succès/erreur) | Menu de navigation et fil d'Ariane (`_nav.php`, `_crumbs.php`) |
| Route `GET/POST /tickets/@id/delete` (page de confirmation + action) | Données de démo (tickets) via `bin/init_db.php` |

> **Débloquer B pendant que A finit le login** : voir le fichier local `dev_login.php` en phase 0.

---

## 3. Qui possède quels fichiers

Pour éviter les conflits, on **découpe** certains fichiers du TD (`layout.php`, `tickets.php`) en plusieurs fichiers.

### Où va le code de `todo-liste.md` ?

| Code du TD | Fichier cible | Propriétaire |
|---|---|---|
| `auth.php` (en entier) | `app/routes/auth.php` | **A** |
| Vues login / register / forgot / reset | `app/views/…` | **A** |
| `profile.php` + `profile.php` (vue) | `app/routes/profile.php`, `app/views/profile.php` | **A** |
| `page_ticket_delete`, `action_ticket_delete`, `page_trash`, `action_ticket_restore`, `action_ticket_purge` + leurs 5 lignes `Flight::route` | `app/routes/trash.php` | **A** |
| Vues `ticket_delete.php`, `trash.php` | `app/views/…` | **A** |
| `app.js`, `error.php`, handlers 404/500 de `index.php` | `public/app.js`, `app/views/error.php` | **A** |
| Zone des messages | `app/views/_flash.php` | **A** |
| `page_tickets_list`, `page_ticket_show`, `page_ticket_new`, `action_ticket_create`, `page_ticket_edit`, `action_ticket_update` + leurs lignes `Flight::route` | `app/routes/tickets.php` | **B** |
| Vues `tickets_list.php`, `ticket_show.php`, `ticket_form.php` | `app/views/…` | **B** |
| `dashboard.php` + vue | `app/routes/dashboard.php`, `app/views/dashboard.php` | **B** |
| Menu, fil d'Ariane | `app/views/_nav.php`, `app/views/_crumbs.php` | **B** |
| `validate_ticket()`, `find_ticket()` | `app/ticket_lib.php` | **Phase 0 (ensemble)**, ensuite modification par PR annoncée |

### Fichiers partagés (« gelés » après la phase 0)

| Fichier | Règle |
|---|---|
| `app/helpers.php`, `app/bootstrap.php`, `public/index.php`, `data/schema.sql` | **Gelés.** Toute modification = petite PR dédiée, annoncée à l'autre avant. |
| `public/style.css` | Chacun écrit **uniquement dans sa zone** (marqueurs `/* ==== A ==== */` et `/* ==== B ==== */`, séparés par des lignes vides). |
| `bin/init_db.php` | Seulement B (données de démo pour la liste et le tableau de bord). |

---

## 4. Phase 0 — Mise en place commune (≈ 45 min, ensemble)

> **Mode pilote / copilote** : une personne tape pendant que l'autre relit et suit sur `todo-liste.md`. On alterne tous les 15 minutes.

### 4.1 Dépôt GitHub (A le crée, B l'accompagne)
- [ ] A : créer le dépôt privé `ticketo-td` sur GitHub (avec un README)
- [ ] A : *Settings → Collaborators* → inviter B ; B accepte l'invitation
- [ ] A : *Settings → Branches → Add rule* sur `main` : cocher **Require a pull request before merging** et **Require approvals (1)**
- [ ] A + B : cloner le dépôt (`git clone git@github.com:<A>/ticketo-td.git`)
- [ ] A + B : configurer son identité : `git config user.name "…"` et `git config user.email "…"`

### 4.2 Le socle du projet (sur une branche `chore/socle`)
- [ ] Copier depuis `todo-liste.md` (Partie A) : `composer.json`, `data/schema.sql`, `bin/init_db.php`, `public/app.js`, `app/helpers.php`, `app/views/error.php`
- [ ] Copier `public/style.css` puis **ajouter les marqueurs** (voir §4.3)
- [ ] Copier `app/bootstrap.php` et **ajouter** `require __DIR__ . '/ticket_lib.php';` après la ligne `require helpers.php`
- [ ] Créer les fichiers modifiés du §4.3 : `.gitignore`, `layout.php` + `_nav.php` + `_crumbs.php` + `_flash.php`, `ticket_lib.php`, `index.php`
- [ ] Créer les **5 fichiers de routes vides** (§4.3)
- [ ] `composer install` puis `php bin/init_db.php`
- [ ] `php -S localhost:8000 -t public` → ouvrir `/` : on doit voir la **page 404** (normal : aucune route encore)
- [ ] Commit, push, ouvrir une PR `chore/socle` ; l'autre relit et **merge**
- [ ] Les deux : `git switch main && git pull`

### 4.3 Code spécifique au travail en binôme

**`.gitignore`**
```
vendor/
data/app.sqlite
data/mails.log
app/routes/dev_login.php
```

**`app/views/layout.php`** (remplace celui du TD : il appelle maintenant des morceaux séparés)
```php
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php if (isset($title)) { echo e($title) . ' · '; } ?>Ticketo</title>
  <link rel="stylesheet" href="/style.css">
</head>
<body>
<?php require __DIR__ . '/_nav.php'; ?>
<main>
  <?php require __DIR__ . '/_crumbs.php'; ?>
  <?php require __DIR__ . '/_flash.php'; ?>
  <?= $content ?>
</main>
<script src="/app.js"></script>
</body>
</html>
```

**`app/views/_nav.php`** (propriétaire : B)
```php
<header>
  <a class="brand" href="/">Ticketo</a>
  <nav>
    <?php if ($user): ?>
      <a href="/dashboard">Tableau de bord</a>
      <a href="/tickets">Tickets</a>
      <?php if ($user['role'] == 'admin'): ?>
        <a href="/trash">Corbeille</a>
      <?php endif; ?>
      <a href="/profile"><?= e($user['name']) ?></a>
      <form method="post" action="/logout" class="inline">
        <?= csrf_field() ?>
        <button>Déconnexion</button>
      </form>
    <?php else: ?>
      <a href="/login">Connexion</a>
      <a href="/register">Inscription</a>
    <?php endif; ?>
  </nav>
</header>
```

**`app/views/_crumbs.php`** (propriétaire : B)
```php
<?php if (isset($crumbs)): ?>
  <nav class="crumbs" aria-label="Fil d'Ariane">
    <?php
    $premier = true;
    foreach ($crumbs as $miette) {
        if (!$premier) { echo ' › '; }
        $premier = false;
        if ($miette[1]) {
            echo '<a href="' . e($miette[1]) . '">' . e($miette[0]) . '</a>';
        } else {
            echo e($miette[0]);
        }
    }
    ?>
  </nav>
<?php endif; ?>
```

**`app/views/_flash.php`** (propriétaire : A)
```php
<?php foreach ($flashes as $f): ?>
  <div class="flash <?= e($f['type']) ?>" role="alert">
    <strong><?= flash_label($f['type']) ?> :</strong> <?= e($f['msg']) ?>
  </div>
<?php endforeach; ?>
```

**`app/ticket_lib.php`** (fonctions partagées sur les tickets)
```php
<?php
// Lit et vérifie les champs du formulaire de ticket (validation côté SERVEUR)
function validate_ticket() {
    $data = array(
        'title'       => post('title'),
        'description' => post('description'),
        'priority'    => post('priority'),
        'status'      => post('status')
    );
    if ($data['priority'] == '') { $data['priority'] = 'medium'; }
    if ($data['status'] == '')   { $data['status'] = 'open'; }

    $errors = array();
    if (mb_strlen($data['title']) < 3 || mb_strlen($data['title']) > 120) {
        $errors['title'] = 'Le titre doit contenir entre 3 et 120 caractères.';
    }
    if (mb_strlen($data['description']) > 2000) {
        $errors['description'] = 'La description ne doit pas dépasser 2000 caractères.';
    }
    if (!isset(PRIORITIES[$data['priority']])) {
        $errors['priority'] = 'Priorité invalide.';
    }
    if (!isset(STATUSES[$data['status']])) {
        $errors['status'] = 'Statut invalide.';
    }
    return array('data' => $data, 'errors' => $errors);
}

// Retourne un ticket visible par l'utilisateur, sinon affiche une 404
function find_ticket($id, $supprime = false) {
    $sql = 'SELECT t.*, u.name AS author FROM tickets t JOIN users u ON u.id = t.user_id WHERE t.id = ?';
    if ($supprime) {
        $sql .= ' AND t.deleted_at IS NOT NULL';
    } else {
        $sql .= ' AND t.deleted_at IS NULL';
    }
    $st = db()->prepare($sql);
    $st->execute(array((int) $id));
    $t = $st->fetch();

    if (!$t || !can_touch($t)) {
        render_page('error', array(
            'title'   => 'Ticket introuvable',
            'message' => "Ce ticket n'existe pas ou n'est plus accessible."
        ), 404);
        exit;
    }
    return $t;
}
```

**`public/index.php`** (version binôme : charge `trash.php` et la connexion de développement)
```php
<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/routes/auth.php';
require __DIR__ . '/../app/routes/tickets.php';
require __DIR__ . '/../app/routes/trash.php';
require __DIR__ . '/../app/routes/dashboard.php';
require __DIR__ . '/../app/routes/profile.php';

// Connexion de développement : fichier LOCAL, jamais versionné (voir .gitignore).
// À supprimer avant le rendu final.
if (file_exists(__DIR__ . '/../app/routes/dev_login.php')) {
    require __DIR__ . '/../app/routes/dev_login.php';
}

function page_home() {
    if (current_user()) {
        redirect('/dashboard');
    }
    redirect('/login');
}

function page_404() {
    render_page('error', array(
        'title'   => 'Page introuvable',
        'message' => "Cette adresse n'existe pas ou plus."
    ), 404);
}

function page_500($e) {
    error_log($e->getMessage());
    render_page('error', array(
        'title'   => 'Oups, un problème est survenu',
        'message' => "Une erreur inattendue s'est produite. Réessayez dans un instant."
    ), 500);
}

Flight::route('GET /', 'page_home');
Flight::map('notFound', 'page_404');
Flight::map('error', 'page_500');

Flight::start();
```

**Les 5 fichiers de routes vides** (à créer tels quels dans `app/routes/`)

```php
<?php
// auth.php — Besoins 1 (propriétaire : A)
```
```php
<?php
// profile.php — Besoin 9 (propriétaire : A)
```
```php
<?php
// trash.php — Besoin 7 (propriétaire : A)
```
```php
<?php
// tickets.php — Besoins 4, 5, 6 (propriétaire : B)
```
```php
<?php
// dashboard.php — Besoin 8 (propriétaire : B)
```

**`public/style.css`** : ajouter à la fin les deux zones réservées (laisser plusieurs lignes vides entre les deux)
```css
/* ==== ZONE A : comptes, formulaires d'authentification, messages ==== */




/* ==== ZONE B : listes, détail, tableau de bord, navigation ==== */
```

**`app/routes/dev_login.php`** — fichier **local seulement** (ignoré par Git), pour que B puisse tester avant que le login de A soit mergé :
```php
<?php
// Usage : http://localhost:8000/dev-login/1 (admin) ou /dev-login/2 (Alice)
function dev_login($id) {
    $_SESSION['uid']  = (int) $id;
    $_SESSION['last'] = time();
    redirect('/dashboard');
}
Flight::route('GET /dev-login/@id', 'dev_login');
```

### 4.4 Fichiers GitHub d'organisation (à ajouter dans la même PR ou une PR `chore/github`)

**`.github/CODEOWNERS`** (remplacer `@pseudoA` et `@pseudoB` par les vrais pseudos GitHub : chacun est automatiquement demandé en relecture sur les fichiers de l'autre)
```
# Fichiers de A
/app/routes/auth.php        @pseudoA
/app/routes/profile.php     @pseudoA
/app/routes/trash.php       @pseudoA
/app/views/login.php        @pseudoA
/app/views/register.php     @pseudoA
/app/views/forgot.php       @pseudoA
/app/views/reset.php        @pseudoA
/app/views/profile.php      @pseudoA
/app/views/ticket_delete.php @pseudoA
/app/views/trash.php        @pseudoA
/app/views/_flash.php       @pseudoA
/app/views/error.php        @pseudoA
/public/app.js              @pseudoA

# Fichiers de B
/app/routes/tickets.php     @pseudoB
/app/routes/dashboard.php   @pseudoB
/app/views/tickets_list.php @pseudoB
/app/views/ticket_show.php  @pseudoB
/app/views/ticket_form.php  @pseudoB
/app/views/dashboard.php    @pseudoB
/app/views/_nav.php         @pseudoB
/app/views/_crumbs.php      @pseudoB
/bin/init_db.php            @pseudoB

# Fichiers partagés : les deux relisent
/app/helpers.php            @pseudoA @pseudoB
/app/bootstrap.php          @pseudoA @pseudoB
/app/ticket_lib.php         @pseudoA @pseudoB
/public/index.php           @pseudoA @pseudoB
/data/schema.sql            @pseudoA @pseudoB
```

**`.github/pull_request_template.md`**
```markdown
## Ce que fait cette PR
Besoin n° … — …

Closes #…

## Comment tester (étapes)
1.
2.

## Checklist de l'auteur
- [ ] J'ai lancé l'appli et testé à la main
- [ ] Chaque fonction privée commence par `require_login();` (ou `require_admin();`)
- [ ] Tout texte affiché dans une vue passe par `e()`
- [ ] Aucun mot de passe, secret ou fichier `.sqlite` dans le commit
- [ ] J'ai fait `git pull --rebase origin main` avant de pousser
- [ ] Je n'ai modifié que mes fichiers (sinon, je l'explique ci-dessus)
```

### 4.5 Créer les labels et les issues automatiquement (optionnel mais pratique)

Avec la [GitHub CLI](https://cli.github.com) (`gh auth login` déjà fait), depuis le dossier du dépôt.

**`bin/create_issues.sh`**
```bash
#!/usr/bin/env bash
# Usage : bash bin/create_issues.sh pseudoA pseudoB
A="$1"
B="$2"

# Labels
for n in 1 2 3 4 5 6 7 8 9 10; do
  gh label create "besoin-$n" --color "6aaa22" 2>/dev/null
done
gh label create "A-comptes"  --color "1D76DB" 2>/dev/null
gh label create "B-tickets"  --color "D93F0B" 2>/dev/null

issue() {   # $1 = titre, $2 = labels, $3 = personne ; le corps est lu sur l'entrée standard
  gh issue create --title "$1" --label "$2" --assignee "$3" --body-file -
}

# ---------- Personne A ----------
issue "A1 · Connexion / déconnexion (Besoin 1)" "A-comptes,besoin-1" "$A" <<'EOF'
Branche : `feat/auth-login` — MERGE EN PREMIER (débloque B)
- [ ] page_login, action_login (limite 5 essais / 15 min, message unique), action_logout
- [ ] Vue login.php
- [ ] Tester : 6 mauvais mots de passe → blocage
EOF

issue "A2 · Inscription + vérification e-mail (Besoin 1)" "A-comptes,besoin-1" "$A" <<'EOF'
Branche : `feat/auth-register`
- [ ] page_register, action_register, action_verify
- [ ] Vue register.php
- [ ] TODO(TD) : bloquer les fonctions sensibles tant que l'e-mail n'est pas vérifié
EOF

issue "A3 · Mot de passe oublié (Besoin 1)" "A-comptes,besoin-1" "$A" <<'EOF'
Branche : `feat/auth-reset`
- [ ] page_forgot, action_forgot, find_reset, page_reset, action_reset
- [ ] Vues forgot.php et reset.php
- [ ] Tester : lien expiré / déjà utilisé → message clair
EOF

issue "A4 · Suppression + corbeille (Besoin 7)" "A-comptes,besoin-7" "$A" <<'EOF'
Branche : `feat/suppression-corbeille`
- [ ] Confirmation, suppression logique, corbeille, restauration, purge (admin)
- [ ] Vues ticket_delete.php et trash.php
- [ ] TODO(TD) : script bin/purge.php (30 jours)
EOF

issue "A5 · Profil et paramètres (Besoin 9)" "A-comptes,besoin-9" "$A" <<'EOF'
Branche : `feat/profil`
- [ ] Infos + préférences, changement de mot de passe (ancien obligatoire), changement d'e-mail vérifié
- [ ] Vue profile.php
- [ ] Tester : poster role=admin à la main → sans effet
EOF

issue "A6 · Audit des droits (Besoin 2)" "A-comptes,besoin-2" "$A" <<'EOF'
Branche : `feat/autorisation-audit`
- [ ] Parcourir TOUTES les routes (auth, tickets, trash, dashboard, profile)
- [ ] Vérifier require_login() / require_admin() en première ligne
- [ ] Tests curl : sans session → 302 ; Alice sur /trash → 403 ; ticket d'autrui → 404
EOF

issue "A7 · Retour utilisateur (Besoin 10)" "A-comptes,besoin-10" "$A" <<'EOF'
Branche : `feat/retour-utilisateur`
- [ ] Vérifier que chaque action_ finit par flash() ou une vue d'erreur
- [ ] app.js : chargement, confirmation, réactivation après 15 s
- [ ] Provoquer une exception : aucune trace technique à l'écran
EOF

# ---------- Personne B ----------
issue "B1 · Navigation (Besoin 3)" "B-tickets,besoin-3" "$B" <<'EOF'
Branche : `feat/navigation`
- [ ] _nav.php (menu selon le rôle), _crumbs.php (fil d'Ariane)
- [ ] Page 404, accueil, aucun lien mort
EOF

issue "B2 · Liste des tickets (Besoin 4)" "B-tickets,besoin-4" "$B" <<'EOF'
Branche : `feat/liste-tickets`
- [ ] page_tickets_list : tri (liste blanche), recherche, filtre, pagination
- [ ] Vue tickets_list.php, message liste vide
- [ ] TODO(TD) : 100 000 tickets, mesurer le temps
EOF

issue "B3 · Détail d'un ticket (Besoin 5)" "B-tickets,besoin-5" "$B" <<'EOF'
Branche : `feat/detail-ticket`
- [ ] page_ticket_show + historique en une requête (pas de N+1)
- [ ] Vue ticket_show.php, retour à la liste avec filtres
EOF

issue "B4 · Formulaire de ticket (Besoin 6)" "B-tickets,besoin-6" "$B" <<'EOF'
Branche : `feat/formulaire-ticket`
- [ ] page_ticket_new/create, page_ticket_edit/update
- [ ] Vue ticket_form.php, erreurs par champ, saisie conservée, anti double envoi
- [ ] TODO(TD) : champ échéance
EOF

issue "B5 · Tableau de bord (Besoin 8)" "B-tickets,besoin-8" "$B" <<'EOF'
Branche : `feat/dashboard`
- [ ] page_dashboard : 4 indicateurs, barres, période, alerte
- [ ] Mêmes totaux que la liste (ticket_scope)
- [ ] TODO(TD) : cache 60 s
EOF

echo "Issues créées."
```

---

## 5. Le workflow Git, pas à pas (à répéter pour chaque tâche)

```bash
# 1) Se mettre à jour
git switch main
git pull --rebase

# 2) Créer sa branche (nom = type/sujet)
git switch -c feat/auth-login

# 3) Travailler, puis committer souvent (petits commits)
git add app/routes/auth.php app/views/login.php
git commit -m "feat(auth): ajoute la connexion avec limite de tentatives"

# 4) Avant de pousser : récupérer le travail de l'autre
git fetch origin
git rebase origin/main

# 5) Pousser et ouvrir la PR
git push -u origin feat/auth-login
gh pr create --fill          # ou via le site GitHub

# 6) Après la revue et le merge : nettoyer
git switch main
git pull --rebase
git branch -d feat/auth-login
```

### Convention de messages de commit

`type(portée): description courte à l'impératif`

| Type | Quand |
|---|---|
| `feat` | nouvelle fonctionnalité |
| `fix` | correction de bug |
| `docs` | README, commentaires |
| `refactor` | réorganisation sans changer le comportement |
| `test` | ajout de tests |
| `chore` | configuration, outillage |

Exemples : `feat(liste): ajoute le tri par colonne` · `fix(auth): message unique pour identifiants incorrects`

### En cas de conflit
```bash
git rebase origin/main      # Git s'arrête sur un conflit
# 1) ouvrir le fichier, repérer <<<<<<< ======= >>>>>>>, garder le bon contenu
# 2) git add <fichier>
# 3) git rebase --continue
# En cas de panique : git rebase --abort (on revient à l'état d'avant)
```
**Règle :** un conflit se règle **à deux** (appel de 5 minutes), jamais en supprimant le code de l'autre « pour que ça passe ».

---

## 6. Tâches de la personne A — « Comptes & sécurité »

| # | Tâche | Besoin | Branche | Fichiers | Durée |
|---|---|---|---|---|---|
| A1 | Connexion / déconnexion | 1 | `feat/auth-login` | `routes/auth.php`, `views/login.php` | 30 min |
| A2 | Inscription + vérification e-mail | 1 | `feat/auth-register` | `routes/auth.php`, `views/register.php` | 35 min |
| A3 | Mot de passe oublié / réinitialisation | 1 | `feat/auth-reset` | `routes/auth.php`, `views/forgot.php`, `views/reset.php` | 35 min |
| A4 | Suppression + corbeille | 7 | `feat/suppression-corbeille` | `routes/trash.php`, `views/ticket_delete.php`, `views/trash.php` | 45 min |
| A5 | Profil et paramètres | 9 | `feat/profil` | `routes/profile.php`, `views/profile.php` | 45 min |
| A6 | Audit des droits | 2 | `feat/autorisation-audit` | (lecture de tous les fichiers de routes + éventuels correctifs signalés à B) | 30 min |
| A7 | Retour utilisateur | 10 | `feat/retour-utilisateur` | `public/app.js`, `views/_flash.php`, `views/error.php` | 25 min |

### Détail des cases à cocher de A
- [ ] **A1** — copier `page_login`, `action_login`, `action_logout` + leurs routes ; tester : bon identifiant, mauvais identifiant, 6 essais → blocage, déconnexion
- [ ] **A1** — ⚠️ **prévenir B dès le merge** pour qu'il fasse `git pull --rebase` et retire son usage de `dev-login`
- [ ] **A2** — `page_register`, `action_register`, `action_verify` ; lire `data/mails.log` pour récupérer le lien ; tester l'e-mail déjà pris
- [ ] **A2** — exercice `TODO(TD)` : refuser les actions sensibles tant que `email_verified_at` est vide
- [ ] **A3** — `page_forgot`, `action_forgot`, `find_reset`, `page_reset`, `action_reset` ; tester : lien utilisé deux fois, lien expiré
- [ ] **A4** — créer `routes/trash.php` avec les 5 fonctions du TD (suppression logique, confirmation, corbeille, restauration, purge) ; tester avec Alice (pas d'accès à `/trash`) et l'admin
- [ ] **A4** — exercice `TODO(TD)` : `bin/purge.php` (tickets supprimés depuis > 30 jours)
- [ ] **A5** — les 3 formulaires du profil ; tester : ancien mot de passe faux, e-mail déjà pris, tentative d'envoyer `role=admin`
- [ ] **A5** — exercice `TODO(TD)` : invalider les autres sessions après changement de mot de passe
- [ ] **A6** — ouvrir chaque fichier de `routes/` : toutes les fonctions privées commencent-elles par `require_login()` ? Tests `curl` du §Partie C du TD ; ouvrir une issue ou commenter la PR de B pour tout oubli
- [ ] **A7** — chaque `action_…` finit par `flash()` ou une vue d'erreur ; provoquer une exception volontaire (renommer une table en local) ; aucune trace SQL visible ; ne pas committer ce test

---

## 7. Tâches de la personne B — « Tickets & pilotage »

| # | Tâche | Besoin | Branche | Fichiers | Durée |
|---|---|---|---|---|---|
| B1 | Navigation | 3 | `feat/navigation` | `views/_nav.php`, `views/_crumbs.php` | 25 min |
| B2 | Liste des tickets | 4 | `feat/liste-tickets` | `routes/tickets.php`, `views/tickets_list.php` | 50 min |
| B3 | Détail d'un ticket | 5 | `feat/detail-ticket` | `routes/tickets.php`, `views/ticket_show.php` | 40 min |
| B4 | Formulaire de ticket (création + modification) | 6 | `feat/formulaire-ticket` | `routes/tickets.php`, `views/ticket_form.php` | 50 min |
| B5 | Tableau de bord | 8 | `feat/dashboard` | `routes/dashboard.php`, `views/dashboard.php` | 40 min |

### Détail des cases à cocher de B
- [ ] **B1** — vérifier le menu avec **deux rôles** (admin et Alice) ; fil d'Ariane ; page 404 ; aucun lien mort (parcourir tous les liens)
- [ ] **B1** — en attendant le login de A : utiliser `/dev-login/1` (admin) et `/dev-login/2` (Alice)
- [ ] **B2** — `page_tickets_list` + route + vue ; tester : tri sur chaque colonne, recherche, filtre par statut, page 2, liste vide ; l'URL contient bien `?q=…&sort=…&page=…`
- [ ] **B2** — exercice `TODO(TD)` : générer 100 000 tickets et mesurer le temps de réponse
- [ ] **B3** — `page_ticket_show` + vue ; tester : `/tickets/99999` → 404 ; ticket d'autrui → 404 ; historique ; bouton « Retour à la liste » avec filtres conservés
- [ ] **B3** — ⚠️ le lien « Supprimer » pointe vers `/tickets/@id/delete`, la page de A (peut rester inactif jusqu'au merge de A4)
- [ ] **B4** — `page_ticket_new`, `action_ticket_create`, `page_ticket_edit`, `action_ticket_update` + vue ; tester : titre vide, double clic, saisie conservée après erreur
- [ ] **B4** — exercice `TODO(TD)` : champ « échéance » avec validation (la modification de `schema.sql` = **PR dédiée annoncée à A**)
- [ ] **B5** — `page_dashboard` + vue ; tester : le nombre de tickets « ouverts » est **identique** à celui de `/tickets?status=open` pour le même compte
- [ ] **B5** — exercice `TODO(TD)` : cache de 60 secondes pour les statistiques

---

## 8. Calendrier conseillé (≈ 4 h 30)

| Horaire | Personne A | Personne B |
|---|---|---|
| **0:00 – 0:45** | **Phase 0 ensemble** : dépôt, socle, PR `chore/socle`, merge | |
| **0:45 – 1:15** | A1 Connexion → **PR #1, merge en premier** | B1 Navigation (avec `dev-login`) |
| **1:15 – 1:30** | 🔁 **Revues croisées** + merge + `git pull --rebase` des deux côtés | |
| **1:30 – 2:15** | A2 Inscription · A3 Réinitialisation | B2 Liste des tickets |
| **2:15 – 2:30** | 🔁 Revues croisées + merge | |
| **2:30 – 3:15** | A4 Corbeille · début de A5 | B3 Détail · B4 Formulaire |
| **3:15 – 3:30** | 🔁 Revues croisées + merge | |
| **3:30 – 4:00** | A5 Profil · A6 Audit des droits · A7 Retour utilisateur | B5 Tableau de bord |
| **4:00 – 4:30** | **Phase finale ensemble** (voir §10) | |

> Si l'un finit avant l'autre : il **relit les PR en attente**, puis prend les exercices `TODO(TD)` ou les bonus de l'autre (en le prévenant), jamais un fichier en cours de modification.

### Que faire quand on attend l'autre ?
- [ ] Relire les PR ouvertes
- [ ] Écrire les scénarios de test de sa prochaine tâche
- [ ] Faire un exercice `TODO(TD)`
- [ ] Mettre à jour le README (installation, comptes de démo)
- [ ] **Ne pas** modifier un fichier de l'autre « pour aider »

---

## 9. Revue croisée : la checklist du relecteur

Pour **chaque PR**, le relecteur télécharge la branche et la **teste** (pas seulement lire) :

```bash
git fetch origin
git switch feat/nom-de-la-branche
php -S localhost:8000 -t public
```

| Point à vérifier | OK |
|---|---|
| La fonctionnalité marche comme décrit dans la PR | ☐ |
| Chaque fonction privée commence par `require_login();` / `require_admin();` | ☐ |
| Tout texte affiché passe par `e()` | ☐ |
| Les requêtes SQL utilisent `prepare` + `?` (jamais de texte de l'utilisateur collé dans le SQL) | ☐ |
| Le tri utilise une liste blanche de colonnes | ☐ |
| Les messages d'erreur sont précis (par champ) et gardent la saisie | ☐ |
| Chaque action se termine par un message (`flash`) ou une vue d'erreur | ☐ |
| Aucun secret, aucun `.sqlite`, aucun `dev_login.php` dans le commit | ☐ |
| Les commits ont des messages clairs (convention du §5) | ☐ |
| Seuls les fichiers du propriétaire sont modifiés | ☐ |

**Comment commenter** : être précis et gentil (« Ligne 42 : ce `echo` n'est pas échappé, peux-tu utiliser `e()` ? »). Utiliser *Request changes* uniquement pour un vrai problème (sécurité, bug) ; sinon *Comment* puis *Approve*.

---

## 10. Phase finale — Intégration (≈ 30 min, ensemble)

- [ ] `git switch main && git pull` chez les deux ; repartir d'une base propre : `rm data/app.sqlite && php bin/init_db.php`
- [ ] **Parcours croisé** : A teste toutes les fonctionnalités de B, B teste toutes celles de A (en notant les bugs en issues)
- [ ] Remplir la **grille de validation** (Partie C de `todo-liste.md`) : 10 lignes, une case chacune
- [ ] Lancer les 2 tests `curl` du TD (accès sans session, POST sans jeton CSRF)
- [ ] Supprimer `app/routes/dev_login.php` en local et le bloc `if (file_exists(...dev_login...))` de `index.php` (PR `chore/nettoyage`)
- [ ] Écrire le **README** : installation en 5 commandes, comptes de démo, répartition A / B
- [ ] Créer le tag de rendu : `git tag v1.0 && git push --tags`
- [ ] Vérifier la contribution de chacun : `git shortlog -sn --all` (les deux doivent avoir des commits et des PR relues)

### Pour le README (modèle)
```markdown
# Ticketo
Mini-gestionnaire de tickets — PHP Flight + SQLite.

## Installation
composer install
php bin/init_db.php
php -S localhost:8000 -t public

## Comptes de démo
admin@demo.test / Admin123!   ·   alice@demo.test / Alice123!

## Équipe
- A (@pseudoA) : authentification, autorisation, suppression, profil, retour utilisateur
- B (@pseudoB) : navigation, liste, détail, formulaire, tableau de bord
```

---

## 11. Check final de la collaboration

- [ ] Aucun commit direct sur `main` (`git log --first-parent main` ne montre que des merges de PR)
- [ ] Chaque PR a été relue par l'autre personne
- [ ] Chaque issue est fermée par une PR (`Closes #n`)
- [ ] Les 10 besoins sont cochés dans la grille de validation
- [ ] Les deux membres savent **expliquer** n'importe quelle partie du code (chacun présente l'autre moitié en 2 minutes)
