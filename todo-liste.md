# TD rapide — Mini-projet « Ticketo » (PHP Flight + SQLite)

> Mettre en pratique les **10 besoins fondamentaux d'une application** : on construit un petit gestionnaire de tickets de support.
> Durée conseillée : 3 à 4 h · Niveau : PHP de base · Stack : **PHP ≥ 7.4, Flight v3, SQLite (PDO)**, pas de framework JS.

---

## 0. Énoncé du mini-projet

**Ticketo** : des utilisateurs créent des tickets (problème, demande). Un **admin** voit tous les tickets, un **utilisateur** ne voit que les siens.

| Entité | Champs |
|---|---|
| `users` | nom, e-mail, mot de passe (haché), rôle (`admin`/`user`), langue, notifications, e-mail vérifié |
| `tickets` | titre, description, statut (`open`/`in_progress`/`closed`), priorité (`low`/`medium`/`high`), auteur, dates, suppression logique |
| `audit_log` | journal : qui a fait quoi sur quel ticket |
| `login_attempts`, `password_resets` | anti-force-brute, réinitialisation de mot de passe |

**Comptes de démo** (créés par le script d'init) : `admin@demo.test` / `Admin123!` · `alice@demo.test` / `Alice123!`

### Règles de syntaxe du TD (volontairement simples)

Tout le code est écrit avec la syntaxe **la plus basique possible** pour qu'on se concentre sur les besoins, pas sur le PHP « moderne » :

- **Une fonction nommée = une page ou une action** (`function page_login() { ... }`), puis on la branche sur une URL avec `Flight::route('GET /login', 'page_login');`
- `array(...)` pour les tableaux, `if / else` classiques, `foreach` simples
- Pas de fonctions fléchées (`fn`), pas de `...$args`, pas de `match`, pas de types (`string`, `?array`…), pas de `[$a, $b] = ...`
- Les protections s'écrivent **en première ligne de la fonction** : `require_login();` ou `require_admin();`
- Dans les vues : `<?= e($valeur) ?>` pour afficher (toujours échapper), `<?php if (...): ?> ... <?php endif; ?>` pour les conditions

> **Flight en 3 lignes** : `Flight::route('GET /tickets', 'ma_fonction');` appelle `ma_fonction()` quand on ouvre `/tickets`. Les morceaux `@id` de l'adresse sont passés en paramètre (`function ma_fonction($id)`). `Flight::start();` lance l'ensemble.

### Comment utiliser ce fichier
1. Fais la **Partie A** (mise en place) : copie chaque fichier de code.
2. Pour chaque besoin (1 → 10), lis les cases à cocher `- [ ]`, **lance l'appli**, puis vérifie/complète le code.
3. Les `// TODO(TD)` dans le code sont des exercices à finir toi-même.
4. Termine par la **Partie C** (grille de validation + scénarios de test).

---

## Partie A — Mise en place

- [ ] Installer PHP ≥ 7.4 avec l'extension `pdo_sqlite` (`php -m | grep sqlite`)
- [ ] Installer Composer
- [ ] Créer l'arborescence ci-dessous
- [ ] `composer install`
- [ ] `php bin/init_db.php` (crée `data/app.sqlite` + données de démo)
- [ ] `php -S localhost:8000 -t public` puis ouvrir http://localhost:8000

### Arborescence

```
ticketo/
├── composer.json
├── .gitignore
├── bin/
│   └── init_db.php
├── data/
│   ├── schema.sql
│   ├── app.sqlite          (généré)
│   └── mails.log           (généré : faux « boîte mail »)
├── public/
│   ├── index.php           (point d'entrée Flight)
│   ├── style.css
│   └── app.js
└── app/
    ├── bootstrap.php
    ├── helpers.php
    ├── routes/
    │   ├── auth.php
    │   ├── tickets.php
    │   ├── dashboard.php
    │   └── profile.php
    └── views/
        ├── layout.php  error.php
        ├── login.php  register.php  forgot.php  reset.php
        ├── tickets_list.php  ticket_show.php  ticket_form.php  ticket_delete.php  trash.php
        ├── dashboard.php
        └── profile.php
```

### `composer.json`

```json
{
  "name": "itu/ticketo",
  "require": {
    "php": ">=7.4",
    "flightphp/core": "^3.0"
  }
}
```

### `.gitignore`

```
vendor/
data/app.sqlite
data/mails.log
```

### `data/schema.sql`

```sql
PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS users (
  id                INTEGER PRIMARY KEY AUTOINCREMENT,
  name              TEXT NOT NULL,
  email             TEXT NOT NULL UNIQUE,
  password_hash     TEXT NOT NULL,
  role              TEXT NOT NULL DEFAULT 'user' CHECK (role IN ('admin','user')),
  lang              TEXT NOT NULL DEFAULT 'fr',
  notify_email      INTEGER NOT NULL DEFAULT 1,
  email_verified_at TEXT,
  verify_token      TEXT,
  pending_email     TEXT,
  created_at        TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS tickets (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  title       TEXT NOT NULL,
  description TEXT NOT NULL DEFAULT '',
  status      TEXT NOT NULL DEFAULT 'open'   CHECK (status   IN ('open','in_progress','closed')),
  priority    TEXT NOT NULL DEFAULT 'medium' CHECK (priority IN ('low','medium','high')),
  -- RESTRICT : on ne peut pas supprimer un utilisateur qui a des tickets (pas d'orphelins, pas de cascade surprise)
  user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
  created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TEXT,
  deleted_at  TEXT                       -- suppression logique
);
CREATE INDEX IF NOT EXISTS idx_tickets_user    ON tickets(user_id);
CREATE INDEX IF NOT EXISTS idx_tickets_deleted ON tickets(deleted_at);

-- Journal : pas de clé étrangère, pour survivre à la suppression définitive
CREATE TABLE IF NOT EXISTS audit_log (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id    INTEGER,
  action     TEXT NOT NULL,
  ticket_id  INTEGER,
  details    TEXT NOT NULL DEFAULT '',
  created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_audit_ticket ON audit_log(ticket_id);

CREATE TABLE IF NOT EXISTS login_attempts (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  email      TEXT NOT NULL,
  ip         TEXT,
  created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_attempts_email ON login_attempts(email, created_at);

CREATE TABLE IF NOT EXISTS password_resets (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  token_hash TEXT NOT NULL,
  expires_at TEXT NOT NULL,
  used_at    TEXT
);
```

### `bin/init_db.php`

```php
<?php
// Usage : php bin/init_db.php
$dir = __DIR__ . '/../data';
if (!is_dir($dir)) {
    mkdir($dir, 0775, true);
}

$pdo = new PDO('sqlite:' . $dir . '/app.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec(file_get_contents($dir . '/schema.sql'));

$nb = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();

if ($nb == 0) {
    // Deux comptes de démonstration
    $sql = "INSERT INTO users(name, email, password_hash, role, email_verified_at)
            VALUES(?, ?, ?, ?, CURRENT_TIMESTAMP)";
    $st = $pdo->prepare($sql);
    $st->execute(array('Admin', 'admin@demo.test', password_hash('Admin123!', PASSWORD_DEFAULT), 'admin'));
    $st->execute(array('Alice', 'alice@demo.test', password_hash('Alice123!', PASSWORD_DEFAULT), 'user'));

    // 40 tickets de démonstration
    $statuses   = array('open', 'in_progress', 'closed');
    $priorities = array('low', 'medium', 'high');

    $sql = "INSERT INTO tickets(title, description, status, priority, user_id, created_at)
            VALUES(?, ?, ?, ?, ?, datetime('now', ?))";
    $st = $pdo->prepare($sql);

    for ($i = 1; $i <= 40; $i++) {
        $owner = 2;               // 2 = Alice
        if ($i % 3 == 0) {
            $owner = 1;           // 1 = Admin
        }
        $status   = $statuses[array_rand($statuses)];
        $priority = $priorities[array_rand($priorities)];
        $age      = '-' . random_int(0, 60) . ' days';

        $st->execute(array("Ticket de démo n°$i", "Description du ticket $i.", $status, $priority, $owner, $age));
    }
    echo "Données de démo créées.\n";
}
echo "Base prête : data/app.sqlite\n";
```

### `public/index.php`

```php
<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/routes/auth.php';
require __DIR__ . '/../app/routes/tickets.php';
require __DIR__ . '/../app/routes/dashboard.php';
require __DIR__ . '/../app/routes/profile.php';

// ----- Page d'accueil : on envoie vers le bon endroit -----
function page_home() {
    if (current_user()) {
        redirect('/dashboard');
    }
    redirect('/login');
}

// ----- Besoin 3 : page 404 propre -----
function page_404() {
    render_page('error', array(
        'title'   => 'Page introuvable',
        'message' => "Cette adresse n'existe pas ou plus."
    ), 404);
}

// ----- Besoin 10 : jamais d'erreur technique affichée telle quelle -----
function page_500($e) {
    error_log($e->getMessage());     // le détail va dans le journal du serveur, pas à l'écran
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

### `app/bootstrap.php`

```php
<?php
// Chargement de Flight et de nos fonctions utiles
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/helpers.php';

// ----- Connexion à SQLite (un seul fichier) -----
Flight::register('db', 'PDO', array('sqlite:' . __DIR__ . '/../data/app.sqlite'), function ($pdo) {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
});

// ----- Session -----
session_set_cookie_params(0, '/', '', false, true);   // cookie non lisible par JavaScript
session_start();

// Besoin 1 : expiration après 30 minutes d'inactivité
define('SESSION_IDLE', 1800);

if (isset($_SESSION['uid'])) {
    $inactif = time() - $_SESSION['last'];
    if ($inactif > SESSION_IDLE) {
        session_unset();
        session_destroy();
        session_start();
        flash('info', 'Votre session a expiré, reconnectez-vous.');
    } else {
        $_SESSION['last'] = time();
    }
}

// ----- Protection CSRF : un jeton secret vérifié sur tous les POST -----
if (!isset($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $jeton = '';
    if (isset($_POST['_csrf']) && is_string($_POST['_csrf'])) {
        $jeton = $_POST['_csrf'];
    }
    if (!hash_equals($_SESSION['csrf'], $jeton)) {
        http_response_code(419);
        echo 'Formulaire expiré. Revenez en arrière, rechargez la page et recommencez.';
        exit;
    }
}
```

### `app/helpers.php`

```php
<?php
// ============================================================
//  Constantes
// ============================================================
define('STATUSES', array('open' => 'Ouvert', 'in_progress' => 'En cours', 'closed' => 'Fermé'));
define('PRIORITIES', array('low' => 'Basse', 'medium' => 'Moyenne', 'high' => 'Haute'));
define('LANGS', array('fr' => 'Français', 'en' => 'English', 'mg' => 'Malagasy'));

// ============================================================
//  Base de données
// ============================================================
function db() {
    return Flight::db();
}

// ============================================================
//  Entrées / sorties
// ============================================================

// Affiche un texte en le protégeant (contre les attaques XSS). À utiliser TOUJOURS dans les vues.
function e($texte) {
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

// Lit un champ de formulaire (POST) et enlève les espaces autour
function post($nom) {
    if (isset($_POST[$nom]) && is_string($_POST[$nom])) {
        return trim($_POST[$nom]);
    }
    return '';
}

// Pareil mais SANS enlever les espaces (pour les mots de passe)
function post_raw($nom) {
    if (isset($_POST[$nom]) && is_string($_POST[$nom])) {
        return $_POST[$nom];
    }
    return '';
}

// Lit un paramètre de l'adresse (?q=abc)
function get_param($nom, $defaut = '') {
    if (isset($_GET[$nom]) && is_string($_GET[$nom])) {
        return trim($_GET[$nom]);
    }
    return $defaut;
}

// Reconstruit l'adresse en gardant les filtres actuels et en changeant quelques valeurs
function url_with($changes) {
    $params = array_merge($_GET, $changes);
    return '?' . http_build_query($params);
}

// Petits aides pour les vues (évitent les conditions dans le HTML)
function selected($a, $b) {
    if ($a == $b) {
        return 'selected';
    }
    return '';
}
function checked($valeur) {
    if ($valeur) {
        return 'checked';
    }
    return '';
}

// ============================================================
//  Navigation et messages (besoins 3 et 10)
// ============================================================
function redirect($adresse) {
    session_write_close();
    header('Location: ' . $adresse);
    exit;
}

// Prépare un message pour la prochaine page affichée
function flash($type, $message) {
    if (!isset($_SESSION['flash'])) {
        $_SESSION['flash'] = array();
    }
    $_SESSION['flash'][] = array('type' => $type, 'msg' => $message);
}

// Récupère les messages et les efface
function take_flash() {
    $messages = array();
    if (isset($_SESSION['flash'])) {
        $messages = $_SESSION['flash'];
    }
    unset($_SESSION['flash']);
    return $messages;
}

function flash_label($type) {
    if ($type == 'success') { return '✔ Succès'; }
    if ($type == 'error')   { return '✖ Erreur'; }
    return 'ℹ Info';
}

// Affiche une vue à l'intérieur du layout
function render_page($vue, $data = array(), $status = 200) {
    http_response_code($status);
    Flight::response()->status($status);

    $data['flashes'] = take_flash();
    $data['user']    = current_user();
    extract($data);                    // transforme chaque clé du tableau en variable ($title, $errors...)

    ob_start();
    require __DIR__ . '/views/' . $vue . '.php';
    $content = ob_get_clean();

    require __DIR__ . '/views/layout.php';
}

// ============================================================
//  Utilisateur connecté et droits (besoins 1 et 2)
// ============================================================

// L'utilisateur est TOUJOURS relu en base : son rôle ne vient jamais du navigateur.
function current_user() {
    if (!isset($_SESSION['uid'])) {
        return null;
    }
    $st = db()->prepare('SELECT id, name, email, role, lang, notify_email, email_verified_at FROM users WHERE id = ?');
    $st->execute(array($_SESSION['uid']));
    $ligne = $st->fetch();
    if ($ligne) {
        return $ligne;
    }
    return null;
}

function is_admin() {
    $u = current_user();
    if ($u && $u['role'] == 'admin') {
        return true;
    }
    return false;
}

// À mettre en PREMIÈRE ligne de chaque page réservée aux utilisateurs connectés
function require_login() {
    if (current_user() == null) {
        flash('error', 'Connectez-vous pour accéder à cette page.');
        redirect('/login');
    }
}

// À mettre en première ligne de chaque page réservée aux admins
function require_admin() {
    require_login();
    if (!is_admin()) {
        render_page('error', array('title' => 'Accès refusé', 'message' => "Vous n'avez pas les droits nécessaires."), 403);
        exit;
    }
}

// Un ticket est modifiable par son auteur ou par un admin
function can_touch($ticket) {
    if (is_admin()) {
        return true;
    }
    $u = current_user();
    if ($u && $ticket['user_id'] == $u['id']) {
        return true;
    }
    return false;
}

// Périmètre des tickets visibles : utilisé par la LISTE et par le TABLEAU DE BORD
// => les totaux sont toujours identiques (besoin 8)
function ticket_scope($alias) {
    $where = array($alias . '.deleted_at IS NULL');
    $args  = array();

    if (!is_admin()) {
        $u = current_user();
        $where[] = $alias . '.user_id = ?';
        $args[]  = $u['id'];
    }
    return array('where' => $where, 'args' => $args);
}

// ============================================================
//  Formulaires (besoin 6)
// ============================================================
function csrf_field() {
    return '<input type="hidden" name="_csrf" value="' . e($_SESSION['csrf']) . '">';
}

// Jeton à usage unique : empêche d'envoyer deux fois le même formulaire
function form_once() {
    $jeton = bin2hex(random_bytes(8));
    $_SESSION['once'][$jeton] = 1;
    return '<input type="hidden" name="_once" value="' . $jeton . '">';
}
function consume_once() {
    $jeton = post('_once');
    if ($jeton != '' && isset($_SESSION['once'][$jeton])) {
        unset($_SESSION['once'][$jeton]);
        return true;
    }
    return false;
}

// Un champ de formulaire complet : étiquette + zone de saisie + message d'erreur
function field($nom, $etiquette, $type = 'text', $anciennes = array(), $erreurs = array()) {
    $valeur = '';
    if ($type != 'password' && isset($anciennes[$nom])) {
        $valeur = $anciennes[$nom];
    }

    $html  = '<label>' . e($etiquette);
    $html .= '<input name="' . $nom . '" type="' . $type . '" value="' . e($valeur) . '"';
    if (isset($erreurs[$nom])) {
        $html .= ' aria-invalid="true" aria-describedby="err-' . $nom . '"';
    }
    $html .= '></label>';

    if (isset($erreurs[$nom])) {
        $html .= '<span class="error" id="err-' . $nom . '">' . e($erreurs[$nom]) . '</span>';
    }
    return $html;
}

// Lien de tri pour les en-têtes de colonnes (besoin 4)
function sort_link($colonne, $etiquette, $tri, $sens) {
    $nouveau_sens = 'asc';
    if ($tri == $colonne && $sens == 'ASC') {
        $nouveau_sens = 'desc';
    }
    $fleche = '';
    if ($tri == $colonne) {
        if ($sens == 'ASC') { $fleche = ' ▲'; } else { $fleche = ' ▼'; }
    }
    $adresse = url_with(array('sort' => $colonne, 'dir' => $nouveau_sens, 'page' => 1));
    return '<a href="' . e($adresse) . '">' . e($etiquette) . $fleche . '</a>';
}

// ============================================================
//  Journal et e-mails
// ============================================================
function audit($action, $ticket_id = null, $details = '') {
    $u = current_user();
    $user_id = null;
    if ($u) {
        $user_id = $u['id'];
    }
    $st = db()->prepare('INSERT INTO audit_log(user_id, action, ticket_id, details) VALUES(?, ?, ?, ?)');
    $st->execute(array($user_id, $action, $ticket_id, $details));
}

// Faux envoi d'e-mail : on écrit simplement dans data/mails.log
function send_mail($a, $sujet, $texte) {
    $ligne  = '[' . date('c') . '] À: ' . $a . ' | Sujet: ' . $sujet . "\n";
    $ligne .= $texte . "\n" . str_repeat('-', 60) . "\n";
    file_put_contents(__DIR__ . '/../data/mails.log', $ligne, FILE_APPEND);
}

function base_url() {
    $host = 'localhost:8000';
    if (isset($_SERVER['HTTP_HOST'])) {
        $host = $_SERVER['HTTP_HOST'];
    }
    return 'http://' . $host;
}
```

### `public/style.css`

```css
*{box-sizing:border-box}
body{font-family:system-ui,sans-serif;margin:0;color:#1b1f33;background:#f4f5f9}
header{display:flex;gap:1.5rem;align-items:center;justify-content:space-between;padding:.8rem 1.5rem;background:#222f75;color:#fff}
header a{color:#fff;text-decoration:none;margin-right:1rem} header .brand{font-weight:700;font-size:1.2rem}
header button{background:none;border:1px solid #fff;color:#fff;padding:.3rem .7rem;border-radius:6px;cursor:pointer}
main{max-width:980px;margin:1.5rem auto;padding:0 1rem}
label{display:block;margin:.8rem 0 .2rem;font-weight:600}
input,select,textarea{display:block;width:100%;padding:.5rem;border:1px solid #b9bdd0;border-radius:6px;font:inherit}
input[aria-invalid=true]{border-color:#b00020;border-width:2px}
button,.btn{background:#6aaa22;color:#fff;border:0;padding:.55rem 1rem;border-radius:6px;cursor:pointer;text-decoration:none;display:inline-block;font:inherit;margin-top:.8rem}
button:disabled{opacity:.6;cursor:wait} button.danger,.btn.danger{background:#b00020}
form.inline{display:inline} form.inline button{margin:0}
.error{color:#b00020;font-size:.9rem}
.flash{padding:.7rem 1rem;border-radius:6px;margin:.8rem 0;border-left:6px solid}
.flash.success{background:#e8f5e1;border-color:#3b8a1d}.flash.error{background:#fdecea;border-color:#b00020}.flash.info{background:#e8eefc;border-color:#2b4fb8}
table{width:100%;border-collapse:collapse;background:#fff}th,td{padding:.55rem;border-bottom:1px solid #e3e5ee;text-align:left}
th a{color:inherit;text-decoration:none}
.filters{display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;margin:1rem 0}.filters input,.filters select{width:auto}
.crumbs{font-size:.9rem;color:#667;margin-bottom:.5rem}.crumbs a{color:#222f75}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1rem;margin:1rem 0}
.card{background:#fff;padding:1rem;border-radius:10px;box-shadow:0 1px 3px #0001}.card strong{display:block;font-size:2rem}
.bar{margin:.4rem 0}.bar div{height:14px;background:#6aaa22;border-radius:4px}
.empty{background:#fff;padding:2rem;text-align:center;border-radius:10px}
.pager{margin:1rem 0;display:flex;gap:1rem;align-items:center}
.muted{color:#667;font-size:.85rem}
```

### `public/app.js`

```js
// Besoin 10 : indicateur de chargement + confirmation + anti double clic (besoin 6)
document.addEventListener('submit', function (e) {
  var form = e.target;

  if (form.dataset.confirm && !confirm(form.dataset.confirm)) {
    e.preventDefault();
    return;
  }
  if (form.hasAttribute('data-debounce')) { return; }

  var bouton = form.querySelector('button');
  if (bouton) {
    var texte = bouton.textContent;
    bouton.disabled = true;
    bouton.textContent = 'Envoi en cours…';
    // Pas de chargement sans fin : on réactive le bouton après 15 secondes
    setTimeout(function () {
      bouton.disabled = false;
      bouton.textContent = texte;
    }, 15000);
  }
});

// Besoin 4 : recherche avec délai de 400 ms (pas de requête à chaque frappe)
var champ = document.querySelector('form[data-debounce] input[type=search]');
if (champ) {
  var minuteur;
  champ.addEventListener('input', function () {
    clearTimeout(minuteur);
    minuteur = setTimeout(function () { champ.form.requestSubmit(); }, 400);
  });
  if (champ.value) {
    champ.focus();
    champ.setSelectionRange(champ.value.length, champ.value.length);
  }
}
```

### `app/views/layout.php`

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

<main>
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

  <?php foreach ($flashes as $f): ?>
    <div class="flash <?= e($f['type']) ?>" role="alert">
      <strong><?= flash_label($f['type']) ?> :</strong> <?= e($f['msg']) ?>
    </div>
  <?php endforeach; ?>

  <?= $content ?>
</main>
<script src="/app.js"></script>
</body>
</html>
```

### `app/views/error.php`

```php
<h1><?= e($title) ?></h1>
<p><?= e($message) ?></p>
<p><a href="/">← Retour à l'accueil</a></p>
```

---

## Besoin 1 — Authentification

**💬 Pour échanger :** *Pourquoi ne jamais stocker un mot de passe en clair ?*
→ Une fuite de la base (ou un admin curieux) exposerait tous les comptes, et les gens réutilisent leurs mots de passe ailleurs. On stocke un **hash lent et salé** (`password_hash`).

### Éléments typiques
- [ ] Inscription (`GET/POST /register`)
- [ ] Connexion et déconnexion (`/login`, `POST /logout`)
- [ ] Mot de passe oublié (`/forgot`, `/reset/@token`)
- [ ] Session ou jeton (JWT) → ici **session PHP** sécurisée *(bonus : refaire la même chose en JWT)*
- [ ] Vérification de l'adresse e-mail (`/verify/@token`)

### Pièges à éviter
- [ ] Mot de passe en clair en base → `password_hash` / `password_verify`
- [ ] Jeton sans date d'expiration → expiration de session après 30 min d'inactivité + jeton de reset valable 1 h
- [ ] Erreur trop précise (« e-mail inconnu ») → message unique « Identifiants incorrects »
- [ ] Aucune limite de tentatives → 5 essais / 15 min par e-mail (table `login_attempts`)
- [ ] Secret JWT écrit dans le code → *(bonus JWT)* le lire depuis une variable d'environnement `JWT_SECRET`, jamais dans Git
- [ ] `TODO(TD)` : bloquer l'accès aux fonctions sensibles tant que l'e-mail n'est pas vérifié

### `app/routes/auth.php`

```php
<?php
define('MAX_ATTEMPTS', 5);
define('LOCK_MINUTES', 15);

// ============================================================
//  Inscription
// ============================================================
function page_register() {
    render_page('register', array('title' => 'Inscription', 'errors' => array(), 'old' => array()));
}

function action_register() {
    $name     = post('name');
    $email    = strtolower(post('email'));
    $password = post_raw('password');
    $confirm  = post_raw('password_confirm');
    $old      = array('name' => $name, 'email' => $email);
    $errors   = array();

    if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
        $errors['name'] = 'Le nom doit contenir entre 2 et 60 caractères.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Adresse e-mail invalide.';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
    }
    if ($password != $confirm) {
        $errors['password_confirm'] = 'Les deux mots de passe sont différents.';
    }

    // L'adresse est-elle déjà prise ?
    if (count($errors) == 0) {
        $st = db()->prepare('SELECT id FROM users WHERE email = ?');
        $st->execute(array($email));
        if ($st->fetch()) {
            $errors['email'] = 'Cette adresse ne peut pas être utilisée.';
        }
    }

    if (count($errors) > 0) {
        render_page('register', array('title' => 'Inscription', 'errors' => $errors, 'old' => $old), 422);
        return;
    }

    $token = bin2hex(random_bytes(16));
    $hash  = password_hash($password, PASSWORD_DEFAULT);

    $st = db()->prepare('INSERT INTO users(name, email, password_hash, verify_token) VALUES(?, ?, ?, ?)');
    $st->execute(array($name, $email, $hash, $token));

    send_mail($email, 'Confirmez votre adresse', 'Cliquez : ' . base_url() . '/verify/' . $token);
    flash('success', 'Compte créé. Confirmez votre e-mail (voir data/mails.log) puis connectez-vous.');
    redirect('/login');
}

// ============================================================
//  Vérification de l'e-mail (sert aussi au changement d'e-mail)
// ============================================================
function action_verify($token) {
    $st = db()->prepare('SELECT id, pending_email FROM users WHERE verify_token = ?');
    $st->execute(array($token));
    $u = $st->fetch();

    if (!$u) {
        flash('error', 'Lien de vérification invalide ou déjà utilisé.');
        redirect('/login');
    }

    if ($u['pending_email']) {
        // Changement d'adresse : on vérifie que personne ne l'a prise entre-temps
        $st = db()->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
        $st->execute(array($u['pending_email'], $u['id']));
        if ($st->fetch()) {
            flash('error', 'Cette adresse est déjà utilisée.');
            redirect('/login');
        }
        $st = db()->prepare('UPDATE users SET email = pending_email, pending_email = NULL, verify_token = NULL,
                             email_verified_at = CURRENT_TIMESTAMP WHERE id = ?');
        $st->execute(array($u['id']));
    } else {
        $st = db()->prepare('UPDATE users SET verify_token = NULL, email_verified_at = CURRENT_TIMESTAMP WHERE id = ?');
        $st->execute(array($u['id']));
    }

    flash('success', 'Adresse e-mail confirmée.');
    redirect('/login');
}

// ============================================================
//  Connexion / déconnexion
// ============================================================
function page_login() {
    render_page('login', array('title' => 'Connexion', 'errors' => array(), 'old' => array()));
}

function action_login() {
    $email = strtolower(post('email'));
    $pw    = post_raw('password');
    $old   = array('email' => $email);

    // 1) Trop de tentatives récentes ?
    $st = db()->prepare("SELECT COUNT(*) FROM login_attempts WHERE email = ? AND created_at > datetime('now', ?)");
    $st->execute(array($email, '-' . LOCK_MINUTES . ' minutes'));
    $nb = $st->fetchColumn();

    if ($nb >= MAX_ATTEMPTS) {
        $errors = array('form' => 'Trop de tentatives. Réessayez dans ' . LOCK_MINUTES . ' minutes.');
        render_page('login', array('title' => 'Connexion', 'errors' => $errors, 'old' => $old), 429);
        return;
    }

    // 2) Vérification du mot de passe
    $st = db()->prepare('SELECT id, password_hash FROM users WHERE email = ?');
    $st->execute(array($email));
    $trouve = $st->fetch();

    $ok = false;
    if ($trouve) {
        $ok = password_verify($pw, $trouve['password_hash']);
    }

    if (!$ok) {
        // Message volontairement vague : on ne dit pas si c'est l'e-mail ou le mot de passe
        $st = db()->prepare('INSERT INTO login_attempts(email, ip) VALUES(?, ?)');
        $st->execute(array($email, $_SERVER['REMOTE_ADDR']));
        $errors = array('form' => 'Identifiants incorrects.');
        render_page('login', array('title' => 'Connexion', 'errors' => $errors, 'old' => $old), 401);
        return;
    }

    // 3) Succès
    $st = db()->prepare('DELETE FROM login_attempts WHERE email = ?');
    $st->execute(array($email));

    session_regenerate_id(true);          // nouvel identifiant de session (sécurité)
    $_SESSION['uid']  = $trouve['id'];
    $_SESSION['last'] = time();

    flash('success', 'Bienvenue !');
    redirect('/dashboard');
}

function action_logout() {
    session_unset();
    session_destroy();
    session_start();
    flash('info', 'Vous êtes déconnecté.');
    redirect('/login');
}

// ============================================================
//  Mot de passe oublié
// ============================================================
function page_forgot() {
    render_page('forgot', array('title' => 'Mot de passe oublié'));
}

function action_forgot() {
    $email = strtolower(post('email'));

    $st = db()->prepare('SELECT id FROM users WHERE email = ?');
    $st->execute(array($email));
    $u = $st->fetch();

    if ($u) {
        $token = bin2hex(random_bytes(32));
        // On ne stocke que l'empreinte (hash) du jeton, jamais le jeton lui-même
        $st = db()->prepare("INSERT INTO password_resets(user_id, token_hash, expires_at)
                             VALUES(?, ?, datetime('now', '+1 hour'))");
        $st->execute(array($u['id'], hash('sha256', $token)));
        send_mail($email, 'Réinitialisation du mot de passe', 'Lien valable 1 h : ' . base_url() . '/reset/' . $token);
    }

    // Même réponse que l'adresse existe ou non
    flash('info', 'Si cette adresse existe, un lien de réinitialisation a été envoyé (voir data/mails.log).');
    redirect('/login');
}

// Cherche une demande de réinitialisation valide (non utilisée, non expirée)
function find_reset($token) {
    $st = db()->prepare("SELECT * FROM password_resets
                         WHERE token_hash = ? AND used_at IS NULL AND expires_at > datetime('now')");
    $st->execute(array(hash('sha256', $token)));
    return $st->fetch();
}

function page_reset($token) {
    if (!find_reset($token)) {
        flash('error', 'Lien expiré ou invalide. Refaites une demande.');
        redirect('/forgot');
    }
    render_page('reset', array('title' => 'Nouveau mot de passe', 'errors' => array(), 'token' => $token));
}

function action_reset($token) {
    $reset = find_reset($token);
    if (!$reset) {
        flash('error', 'Lien expiré ou invalide. Refaites une demande.');
        redirect('/forgot');
    }

    $pw      = post_raw('password');
    $confirm = post_raw('password_confirm');
    $errors  = array();

    if (strlen($pw) < 8) {
        $errors['password'] = 'Au moins 8 caractères.';
    }
    if ($pw != $confirm) {
        $errors['password_confirm'] = 'Les deux mots de passe sont différents.';
    }
    if (count($errors) > 0) {
        render_page('reset', array('title' => 'Nouveau mot de passe', 'errors' => $errors, 'token' => $token), 422);
        return;
    }

    $st = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
    $st->execute(array(password_hash($pw, PASSWORD_DEFAULT), $reset['user_id']));

    $st = db()->prepare('UPDATE password_resets SET used_at = CURRENT_TIMESTAMP WHERE id = ?');
    $st->execute(array($reset['id']));

    flash('success', 'Mot de passe modifié. Connectez-vous.');
    redirect('/login');
}

// ============================================================
//  Branchement des adresses sur les fonctions
// ============================================================
Flight::route('GET /register',        'page_register');
Flight::route('POST /register',       'action_register');
Flight::route('GET /verify/@token',   'action_verify');
Flight::route('GET /login',           'page_login');
Flight::route('POST /login',          'action_login');
Flight::route('POST /logout',         'action_logout');
Flight::route('GET /forgot',          'page_forgot');
Flight::route('POST /forgot',         'action_forgot');
Flight::route('GET /reset/@token',    'page_reset');
Flight::route('POST /reset/@token',   'action_reset');
```

### Vues d'authentification

`app/views/login.php`
```php
<h1>Connexion</h1>
<form method="post" action="/login" novalidate>
  <?= csrf_field() ?>
  <?= field('email', 'Adresse e-mail', 'email', $old, $errors) ?>
  <?= field('password', 'Mot de passe', 'password', array(), $errors) ?>

  <?php if (isset($errors['form'])): ?>
    <p class="error" role="alert"><?= e($errors['form']) ?></p>
  <?php endif; ?>

  <button>Se connecter</button>
</form>
<p><a href="/forgot">Mot de passe oublié ?</a> · <a href="/register">Créer un compte</a></p>
```

`app/views/register.php`
```php
<h1>Inscription</h1>
<form method="post" action="/register" novalidate>
  <?= csrf_field() ?>
  <?= field('name', 'Nom', 'text', $old, $errors) ?>
  <?= field('email', 'Adresse e-mail', 'email', $old, $errors) ?>
  <?= field('password', 'Mot de passe (8 caractères min.)', 'password', array(), $errors) ?>
  <?= field('password_confirm', 'Confirmer le mot de passe', 'password', array(), $errors) ?>
  <button>Créer mon compte</button>
</form>
```

`app/views/forgot.php`
```php
<h1>Mot de passe oublié</h1>
<form method="post" action="/forgot" novalidate>
  <?= csrf_field() ?>
  <?= field('email', 'Votre adresse e-mail', 'email') ?>
  <button>Envoyer le lien</button>
</form>
```

`app/views/reset.php`
```php
<h1>Nouveau mot de passe</h1>
<form method="post" action="/reset/<?= e($token) ?>" novalidate>
  <?= csrf_field() ?>
  <?= field('password', 'Nouveau mot de passe', 'password', array(), $errors) ?>
  <?= field('password_confirm', 'Confirmer', 'password', array(), $errors) ?>
  <button>Enregistrer</button>
</form>
```

---

## Besoin 2 — Autorisation

**💬 Pour échanger :** *Masquer un bouton suffit-il à protéger une action ?*
→ Non. Un utilisateur peut appeler l'URL/l'API directement. Le **serveur** doit refuser, l'interface ne fait que de l'ergonomie.

### Éléments typiques
- [ ] Rôles (`admin`, `user`) → colonne `users.role` (contrainte `CHECK`)
- [ ] Pages protégées → `require_login();` en première ligne de la fonction
- [ ] Routes d'API protégées → même chose, aussi sur les **POST**
- [ ] Droits par action → `require_admin();` pour corbeille / restauration / purge
- [ ] Propriété des données → `ticket_scope()` et `can_touch()` (voir `helpers.php`)

### Pièges à éviter
- [ ] Contrôle uniquement côté interface → tester en tapant l'URL à la main
- [ ] Rôle envoyé par le client → le rôle est relu **en base** dans `current_user()`, jamais lu dans un champ ou un cookie
- [ ] Route d'API oubliée → ouvrir chaque fichier de `routes/` et vérifier que **chaque** fonction `page_…`/`action_…` privée commence par `require_login();`
- [ ] Accès aux données d'autrui par l'id → `find_ticket()` répond **404** si le ticket n'est pas à toi (on ne révèle pas son existence)
- [ ] Trop de rôles à maintenir → 2 rôles suffisent ici, résiste à l'envie d'en ajouter

> Le code de cette partie est déjà dans `helpers.php` (`require_login`, `require_admin`, `can_touch`, `ticket_scope`).

---

## Besoin 3 — Navigation

**💬 Pour échanger :** *Que voit un visiteur qui tape une adresse inexistante ?*
→ Une page 404 claire avec un lien de retour (`Flight::map('notFound', 'page_404');` dans `index.php`).

### Éléments typiques
- [ ] Menu principal (`layout.php`)
- [ ] Routes : une adresse par écran (`/tickets`, `/tickets/12`, `/profile`…)
- [ ] Fil d'Ariane (variable `$crumbs` passée aux vues)
- [ ] Page d'accueil (`/` redirige vers `/dashboard` ou `/login`)
- [ ] Page 404 (`error.php`)

### Pièges à éviter
- [ ] Même menu pour tous les rôles → « Corbeille » visible seulement pour l'admin
- [ ] Aucun retour arrière possible → liens « Annuler » / « Retour à la liste » partout
- [ ] Liens morts → parcourir chaque lien du menu et des pages
- [ ] État perdu au rafraîchissement → filtres, tri et page sont **dans l'URL** (`?q=…&sort=…&page=2`)
- [ ] Trop de niveaux à traverser → toute page à ≤ 2 clics depuis le menu

---

## Besoin 4 — Liste

**💬 Pour échanger :** *Que se passe-t-il avec 100 000 lignes à afficher ?*
→ Le navigateur et le serveur s'effondrent. On **pagine côté SQL** (`LIMIT/OFFSET`), on filtre et on trie côté SQL.

### Éléments typiques
- [ ] Tableau (ou cartes)
- [ ] Tri par colonne (en-têtes cliquables)
- [ ] Recherche (titre + description)
- [ ] Filtres (statut)
- [ ] Pagination (10 par page)

### Pièges à éviter
- [ ] Tout charger d'un seul coup → `LIMIT 10 OFFSET …`
- [ ] Recherche à chaque frappe sans délai → *debounce* 400 ms dans `app.js`
- [ ] Tri limité à la page courante → le tri est dans le `ORDER BY` (liste blanche de colonnes)
- [ ] Liste vide sans message → bloc « Aucun ticket ne correspond… »
- [ ] Filtres perdus au retour → `$_SESSION['list_qs']` mémorise l'adresse pour le lien « Retour à la liste »
- [ ] `TODO(TD)` : générer 100 000 tickets (boucle dans `init_db.php`) et mesurer le temps de `/tickets`

### `app/routes/tickets.php`

```php
<?php
// ============================================================
//  Fonctions utiles pour les tickets
// ============================================================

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

// Retourne un ticket visible par l'utilisateur, sinon affiche une 404 (besoins 2 et 5)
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

// ============================================================
//  BESOIN 4 : LISTE
// ============================================================
function page_tickets_list() {
    require_login();

    // Colonnes autorisées pour le tri (liste blanche : on n'insère JAMAIS le texte de l'utilisateur dans le SQL)
    $sortable = array(
        'title'      => 't.title',
        'status'     => 't.status',
        'priority'   => "CASE t.priority WHEN 'high' THEN 3 WHEN 'medium' THEN 2 ELSE 1 END",
        'author'     => 'u.name',
        'created_at' => 't.created_at'
    );

    $q      = get_param('q');
    $status = get_param('status');
    $sort   = get_param('sort', 'created_at');
    if (!isset($sortable[$sort])) {
        $sort = 'created_at';
    }
    $dir = 'DESC';
    if (strtolower(get_param('dir', 'desc')) == 'asc') {
        $dir = 'ASC';
    }

    // Construction de la condition WHERE
    $scope = ticket_scope('t');
    $where = $scope['where'];
    $args  = $scope['args'];

    if ($q != '') {
        $where[] = '(t.title LIKE ? OR t.description LIKE ?)';
        $args[]  = '%' . $q . '%';
        $args[]  = '%' . $q . '%';
    }
    if (isset(STATUSES[$status])) {
        $where[] = 't.status = ?';
        $args[]  = $status;
    }
    $w = implode(' AND ', $where);

    // Combien de résultats au total ?
    $st = db()->prepare('SELECT COUNT(*) FROM tickets t JOIN users u ON u.id = t.user_id WHERE ' . $w);
    $st->execute($args);
    $total = (int) $st->fetchColumn();

    // Pagination
    $par_page = 10;
    $pages    = (int) ceil($total / $par_page);
    if ($pages < 1) { $pages = 1; }
    $page = (int) get_param('page', '1');
    if ($page < 1)       { $page = 1; }
    if ($page > $pages)  { $page = $pages; }
    $offset = ($page - 1) * $par_page;

    // Les tickets de la page demandée
    $sql = 'SELECT t.*, u.name AS author FROM tickets t JOIN users u ON u.id = t.user_id
            WHERE ' . $w . ' ORDER BY ' . $sortable[$sort] . ' ' . $dir . ', t.id DESC
            LIMIT ' . $par_page . ' OFFSET ' . $offset;
    $st = db()->prepare($sql);
    $st->execute($args);
    $tickets = $st->fetchAll();

    // On mémorise l'adresse pour le lien « Retour à la liste »
    $_SESSION['list_qs'] = $_SERVER['QUERY_STRING'];

    render_page('tickets_list', array(
        'title'   => 'Tickets',
        'tickets' => $tickets,
        'q'       => $q,
        'status'  => $status,
        'sort'    => $sort,
        'dir'     => $dir,
        'page'    => $page,
        'pages'   => $pages,
        'total'   => $total,
        'crumbs'  => array(array('Accueil', '/dashboard'), array('Tickets', null))
    ));
}

// ============================================================
//  BESOIN 5 : DÉTAIL
// ============================================================
function page_ticket_show($id) {
    require_login();
    $t = find_ticket($id);

    // L'historique est chargé en UNE seule requête (jointure) : pas de N+1
    $st = db()->prepare('SELECT a.*, u.name AS who FROM audit_log a
                         LEFT JOIN users u ON u.id = a.user_id
                         WHERE a.ticket_id = ? ORDER BY a.id DESC');
    $st->execute(array($t['id']));
    $history = $st->fetchAll();

    // Lien de retour qui conserve les filtres
    $back = '/tickets';
    if (isset($_SESSION['list_qs']) && $_SESSION['list_qs'] != '') {
        $back = '/tickets?' . $_SESSION['list_qs'];
    }

    render_page('ticket_show', array(
        'title'   => $t['title'],
        't'       => $t,
        'history' => $history,
        'back'    => $back,
        'crumbs'  => array(array('Accueil', '/dashboard'), array('Tickets', $back), array('Ticket #' . $t['id'], null))
    ));
}

// ============================================================
//  BESOIN 6 : FORMULAIRE (création)
// ============================================================
function page_ticket_new() {
    require_login();
    render_page('ticket_form', array(
        'title'   => 'Nouveau ticket',
        'heading' => 'Nouveau ticket',
        'action'  => '/tickets',
        'cancel'  => '/tickets',
        'ticket'  => array('title' => '', 'description' => '', 'priority' => 'medium', 'status' => 'open'),
        'errors'  => array(),
        'crumbs'  => array(array('Accueil', '/dashboard'), array('Tickets', '/tickets'), array('Nouveau', null))
    ));
}

function action_ticket_create() {
    require_login();

    // Anti double envoi
    if (!consume_once()) {
        flash('info', 'Ce formulaire a déjà été envoyé.');
        redirect('/tickets');
    }

    $resultat = validate_ticket();
    $data     = $resultat['data'];
    $errors   = $resultat['errors'];

    if (count($errors) > 0) {
        // On ré-affiche le formulaire avec la saisie conservée
        render_page('ticket_form', array(
            'title'   => 'Nouveau ticket',
            'heading' => 'Nouveau ticket',
            'action'  => '/tickets',
            'cancel'  => '/tickets',
            'ticket'  => $data,
            'errors'  => $errors
        ), 422);
        return;
    }

    $u = current_user();
    $st = db()->prepare('INSERT INTO tickets(title, description, priority, status, user_id) VALUES(?, ?, ?, ?, ?)');
    $st->execute(array($data['title'], $data['description'], $data['priority'], $data['status'], $u['id']));
    $id = (int) db()->lastInsertId();

    audit('create', $id, $data['title']);
    flash('success', 'Ticket créé.');
    redirect('/tickets/' . $id);
}

// ============================================================
//  BESOIN 6 : FORMULAIRE (modification)
// ============================================================
function page_ticket_edit($id) {
    require_login();
    $t = find_ticket($id);

    render_page('ticket_form', array(
        'title'   => 'Modifier',
        'heading' => 'Modifier le ticket #' . $t['id'],
        'action'  => '/tickets/' . $t['id'],
        'cancel'  => '/tickets/' . $t['id'],
        'ticket'  => $t,
        'errors'  => array(),
        'crumbs'  => array(array('Accueil', '/dashboard'), array('Tickets', '/tickets'),
                           array('Ticket #' . $t['id'], '/tickets/' . $t['id']), array('Modifier', null))
    ));
}

function action_ticket_update($id) {
    require_login();
    $t = find_ticket($id);

    if (!consume_once()) {
        flash('info', 'Ce formulaire a déjà été envoyé.');
        redirect('/tickets/' . $t['id']);
    }

    $resultat = validate_ticket();
    $data     = $resultat['data'];
    $errors   = $resultat['errors'];

    if (count($errors) > 0) {
        render_page('ticket_form', array(
            'title'   => 'Modifier',
            'heading' => 'Modifier le ticket #' . $t['id'],
            'action'  => '/tickets/' . $t['id'],
            'cancel'  => '/tickets/' . $t['id'],
            'ticket'  => $data,
            'errors'  => $errors
        ), 422);
        return;
    }

    $st = db()->prepare('UPDATE tickets SET title = ?, description = ?, priority = ?, status = ?,
                         updated_at = CURRENT_TIMESTAMP WHERE id = ?');
    $st->execute(array($data['title'], $data['description'], $data['priority'], $data['status'], $t['id']));

    $details = 'modification';
    if ($t['status'] != $data['status']) {
        $details = 'statut : ' . $t['status'] . ' → ' . $data['status'];
    }
    audit('update', (int) $t['id'], $details);

    flash('success', 'Ticket enregistré.');
    redirect('/tickets/' . $t['id']);
}

// ============================================================
//  BESOIN 7 : SUPPRESSION (logique, avec confirmation)
// ============================================================
function page_ticket_delete($id) {
    require_login();
    $t = find_ticket($id);

    render_page('ticket_delete', array(
        'title'  => 'Supprimer',
        't'      => $t,
        'crumbs' => array(array('Accueil', '/dashboard'), array('Tickets', '/tickets'),
                          array('Ticket #' . $t['id'], '/tickets/' . $t['id']), array('Supprimer', null))
    ));
}

function action_ticket_delete($id) {
    require_login();
    $t = find_ticket($id);          // vérifie aussi le droit de supprimer

    $st = db()->prepare('UPDATE tickets SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?');
    $st->execute(array($t['id']));

    audit('soft_delete', (int) $t['id'], $t['title']);
    flash('success', 'Ticket mis à la corbeille.');
    redirect('/tickets');
}

// ----- Corbeille : réservée à l'admin -----
function page_trash() {
    require_admin();

    $st = db()->query('SELECT t.*, u.name AS author FROM tickets t JOIN users u ON u.id = t.user_id
                       WHERE t.deleted_at IS NOT NULL ORDER BY t.deleted_at DESC');
    $rows = $st->fetchAll();

    render_page('trash', array(
        'title'  => 'Corbeille',
        'rows'   => $rows,
        'crumbs' => array(array('Accueil', '/dashboard'), array('Corbeille', null))
    ));
}

function action_ticket_restore($id) {
    require_admin();
    $t = find_ticket($id, true);

    $st = db()->prepare('UPDATE tickets SET deleted_at = NULL WHERE id = ?');
    $st->execute(array($t['id']));

    audit('restore', (int) $t['id']);
    flash('success', 'Ticket restauré.');
    redirect('/trash');
}

// Suppression DÉFINITIVE (irréversible)
function action_ticket_purge($id) {
    require_admin();
    $t = find_ticket($id, true);

    audit('purge', (int) $t['id'], $t['title']);      // le journal survit (pas de clé étrangère)
    $st = db()->prepare('DELETE FROM tickets WHERE id = ?');
    $st->execute(array($t['id']));

    flash('success', 'Ticket supprimé définitivement.');
    redirect('/trash');
}

// ============================================================
//  Branchement des adresses sur les fonctions
// ============================================================
Flight::route('GET /tickets',                          'page_tickets_list');
Flight::route('GET /tickets/new',                      'page_ticket_new');
Flight::route('POST /tickets',                         'action_ticket_create');
Flight::route('GET /tickets/@id:[0-9]+',               'page_ticket_show');
Flight::route('GET /tickets/@id:[0-9]+/edit',          'page_ticket_edit');
Flight::route('POST /tickets/@id:[0-9]+',              'action_ticket_update');
Flight::route('GET /tickets/@id:[0-9]+/delete',        'page_ticket_delete');
Flight::route('POST /tickets/@id:[0-9]+/delete',       'action_ticket_delete');
Flight::route('GET /trash',                            'page_trash');
Flight::route('POST /tickets/@id:[0-9]+/restore',      'action_ticket_restore');
Flight::route('POST /tickets/@id:[0-9]+/purge',        'action_ticket_purge');
```

### `app/views/tickets_list.php`

```php
<h1>Tickets <span class="muted">(<?= $total ?>)</span></h1>
<p><a class="btn" href="/tickets/new">+ Nouveau ticket</a></p>

<form method="get" class="filters" data-debounce>
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Rechercher un titre ou une description…" aria-label="Rechercher">

  <select name="status" aria-label="Filtrer par statut">
    <option value="">Tous les statuts</option>
    <?php foreach (STATUSES as $code => $libelle): ?>
      <option value="<?= $code ?>" <?= selected($status, $code) ?>><?= e($libelle) ?></option>
    <?php endforeach; ?>
  </select>

  <input type="hidden" name="sort" value="<?= e($sort) ?>">
  <input type="hidden" name="dir" value="<?= e(strtolower($dir)) ?>">
  <button style="margin:0">Filtrer</button>
  <a href="/tickets">Réinitialiser</a>
</form>

<?php if (count($tickets) == 0): ?>
  <div class="empty">
    Aucun ticket ne correspond à votre recherche.<br>
    <a href="/tickets/new">Créer un ticket</a> ou modifiez vos filtres.
  </div>
<?php else: ?>
  <table>
    <thead>
      <tr>
        <th><?= sort_link('title', 'Titre', $sort, $dir) ?></th>
        <th><?= sort_link('status', 'Statut', $sort, $dir) ?></th>
        <th><?= sort_link('priority', 'Priorité', $sort, $dir) ?></th>
        <th><?= sort_link('author', 'Auteur', $sort, $dir) ?></th>
        <th><?= sort_link('created_at', 'Créé le', $sort, $dir) ?></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($tickets as $t): ?>
        <tr>
          <td><a href="/tickets/<?= (int) $t['id'] ?>"><?= e($t['title']) ?></a></td>
          <td><?= e(STATUSES[$t['status']]) ?></td>
          <td><?= e(PRIORITIES[$t['priority']]) ?></td>
          <td><?= e($t['author']) ?></td>
          <td><?= e(substr($t['created_at'], 0, 10)) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <div class="pager">
    <?php if ($page > 1): ?>
      <a href="<?= e(url_with(array('page' => $page - 1))) ?>">← Précédent</a>
    <?php endif; ?>
    <span>Page <?= $page ?> / <?= $pages ?></span>
    <?php if ($page < $pages): ?>
      <a href="<?= e(url_with(array('page' => $page + 1))) ?>">Suivant →</a>
    <?php endif; ?>
  </div>
<?php endif; ?>
```

---

## Besoin 5 — Détail

**💬 Pour échanger :** *Quelles données liées afficher sans ralentir la page ?*
→ Celles dont l'utilisateur a besoin tout de suite (auteur, historique récent), chargées par **jointure** ; le reste peut être chargé à la demande.

### Éléments typiques
- [ ] Informations principales
- [ ] Données liées (auteur)
- [ ] Historique (table `audit_log`)
- [ ] Actions possibles (modifier / supprimer)
- [ ] Retour vers la liste (avec filtres conservés)

### Pièges à éviter
- [ ] Identifiant inexistant non géré → `find_ticket()` renvoie une 404 propre
- [ ] Requêtes multiples pour une page (N+1) → historique chargé avec **un seul** `JOIN`
- [ ] Données sensibles exposées → on ne sélectionne jamais `password_hash` dans les vues
- [ ] Actions visibles sans droit → les boutons ne s'affichent que si `can_touch()` (et le serveur re-vérifie)
- [ ] Lien impossible à partager → URL propre `/tickets/12` (pas d'état caché en session)

### `app/views/ticket_show.php`

```php
<h1><?= e($t['title']) ?></h1>
<dl>
  <dt>Statut</dt><dd><?= e(STATUSES[$t['status']]) ?></dd>
  <dt>Priorité</dt><dd><?= e(PRIORITIES[$t['priority']]) ?></dd>
  <dt>Auteur</dt><dd><?= e($t['author']) ?></dd>
  <dt>Créé le</dt><dd><?= e($t['created_at']) ?></dd>
  <dt>Description</dt>
  <dd>
    <?php if ($t['description'] == ''): ?>
      <em>Aucune description.</em>
    <?php else: ?>
      <?= nl2br(e($t['description'])) ?>
    <?php endif; ?>
  </dd>
</dl>

<?php if (can_touch($t)): ?>
  <p>
    <a class="btn" href="/tickets/<?= (int) $t['id'] ?>/edit">Modifier</a>
    <a class="btn danger" href="/tickets/<?= (int) $t['id'] ?>/delete">Supprimer</a>
  </p>
<?php endif; ?>

<h2>Historique</h2>
<?php if (count($history) == 0): ?>
  <p class="muted">Aucune action enregistrée.</p>
<?php else: ?>
  <ul>
    <?php foreach ($history as $h): ?>
      <li>
        <?= e($h['created_at']) ?> — <strong><?= e($h['who']) ?></strong> : <?= e($h['action']) ?>
        <?php if ($h['details'] != ''): ?>(<?= e($h['details']) ?>)<?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<p><a href="<?= e($back) ?>">← Retour à la liste</a></p>
```

---

## Besoin 6 — Formulaire

**💬 Pour échanger :** *Qui valide en dernier : le client ou le serveur ?*
→ **Le serveur, toujours.** La validation client (HTML/JS) n'est que du confort ; elle se contourne en 10 secondes.

### Éléments typiques
- [ ] Champs typés (`type="email"`, `select` avec valeurs autorisées)
- [ ] Validation (fonction `validate_ticket()`)
- [ ] Messages d'erreur (un message précis **par champ**)
- [ ] Valeurs par défaut (priorité `medium`, statut `open`)
- [ ] Annuler et enregistrer

### Pièges à éviter
- [ ] Validation côté client seulement → tout est revérifié dans les fonctions `action_…`
- [ ] Message d'erreur vague → « Le titre doit contenir entre 3 et 120 caractères »
- [ ] Double envoi du formulaire → jeton à usage unique `form_once()` + bouton désactivé (`app.js`)
- [ ] Saisie perdue après une erreur → la vue est ré-affichée avec `'ticket' => $data`
- [ ] Trop de champs d'un coup → 4 champs seulement
- [ ] `TODO(TD)` : ajouter un champ « échéance » (date) avec validation (format + pas dans le passé)

### `app/views/ticket_form.php`

```php
<h1><?= e($heading) ?></h1>
<form method="post" action="<?= e($action) ?>" novalidate>
  <?= csrf_field() ?>
  <?= form_once() ?>

  <?= field('title', 'Titre', 'text', $ticket, $errors) ?>

  <label>Description
    <textarea name="description" rows="5"><?= e($ticket['description']) ?></textarea>
  </label>
  <?php if (isset($errors['description'])): ?>
    <span class="error"><?= e($errors['description']) ?></span>
  <?php endif; ?>

  <label>Priorité
    <select name="priority">
      <?php foreach (PRIORITIES as $code => $libelle): ?>
        <option value="<?= $code ?>" <?= selected($ticket['priority'], $code) ?>><?= e($libelle) ?></option>
      <?php endforeach; ?>
    </select>
  </label>

  <label>Statut
    <select name="status">
      <?php foreach (STATUSES as $code => $libelle): ?>
        <option value="<?= $code ?>" <?= selected($ticket['status'], $code) ?>><?= e($libelle) ?></option>
      <?php endforeach; ?>
    </select>
  </label>

  <button>Enregistrer</button>
  <a href="<?= e($cancel) ?>">Annuler</a>
</form>
```

---

## Besoin 7 — Suppression

**💬 Pour échanger :** *Faut-il vraiment effacer la ligne en base ?*
→ Rarement du premier coup : on fait une **suppression logique** (`deleted_at`), restaurable, et on ne purge définitivement que de façon contrôlée.

### Éléments typiques
- [ ] Confirmation (page `/tickets/@id/delete`)
- [ ] Suppression logique (`deleted_at`)
- [ ] Suppression définitive (admin, depuis la corbeille)
- [ ] Corbeille (`/trash`)
- [ ] Journal de l'action (`audit_log`)

### Pièges à éviter
- [ ] Aucune confirmation → page de confirmation obligatoire avant le `POST`
- [ ] Données liées orphelines → `ON DELETE RESTRICT` sur `tickets.user_id`
- [ ] Cascade mal maîtrisée → aucune cascade sur les tickets ; cascade volontaire uniquement sur `password_resets`
- [ ] Suppression sans contrôle de droit → `find_ticket()` + `can_touch()` dans `action_ticket_delete`
- [ ] Restauration impossible → bouton « Restaurer » dans la corbeille
- [ ] `TODO(TD)` : purger automatiquement les tickets supprimés depuis plus de 30 jours (script `bin/purge.php`)

> Le code des fonctions est dans `app/routes/tickets.php` (partie Besoin 7).

### `app/views/ticket_delete.php`

```php
<h1>Supprimer ce ticket ?</h1>
<p>
  Le ticket <strong>« <?= e($t['title']) ?> »</strong> sera placé dans la corbeille.
  <?php if (is_admin()): ?>
    Vous pourrez le restaurer.
  <?php else: ?>
    Un administrateur pourra le restaurer.
  <?php endif; ?>
</p>
<form method="post" action="/tickets/<?= (int) $t['id'] ?>/delete">
  <?= csrf_field() ?>
  <button class="danger">Oui, supprimer</button>
  <a href="/tickets/<?= (int) $t['id'] ?>">Annuler</a>
</form>
```

### `app/views/trash.php`

```php
<h1>Corbeille</h1>
<?php if (count($rows) == 0): ?>
  <div class="empty">La corbeille est vide.</div>
<?php else: ?>
  <table>
    <thead>
      <tr><th>Titre</th><th>Auteur</th><th>Supprimé le</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= e($r['title']) ?></td>
          <td><?= e($r['author']) ?></td>
          <td><?= e($r['deleted_at']) ?></td>
          <td>
            <form method="post" action="/tickets/<?= (int) $r['id'] ?>/restore" class="inline">
              <?= csrf_field() ?>
              <button>Restaurer</button>
            </form>
            <form method="post" action="/tickets/<?= (int) $r['id'] ?>/purge" class="inline"
                  data-confirm="Suppression DÉFINITIVE, irréversible. Continuer ?">
              <?= csrf_field() ?>
              <button class="danger">Purger</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
```

---

## Besoin 8 — Tableau de bord

**💬 Pour échanger :** *Quels trois chiffres le directeur veut-il voir en premier ?*
→ À décider avec le métier. Ici : tickets **ouverts**, tickets **en retard** (priorité haute non fermés depuis > 7 j), tickets **créés sur la période**.

### Éléments typiques
- [ ] Indicateurs clés (cartes)
- [ ] Graphiques (barres CSS par statut)
- [ ] Période choisie (7 / 30 / 90 jours)
- [ ] Alertes (tickets prioritaires en retard)
- [ ] Raccourcis vers les actions

### Pièges à éviter
- [ ] Trop d'indicateurs → 4 cartes maximum
- [ ] Chiffres sans date ni source → pied de page « Données au … — source : table tickets »
- [ ] Calculs lourds à chaque ouverture → `TODO(TD)` : mettre le résultat en cache 60 s (fichier ou table `stats_cache`)
- [ ] Graphique inadapté aux données → barres pour comparer des catégories (statuts)
- [ ] Totaux différents de ceux des listes → **même** fonction `ticket_scope()` pour la liste et le tableau de bord

### `app/routes/dashboard.php`

```php
<?php
function page_dashboard() {
    require_login();

    // Période choisie : 7, 30 ou 90 jours (30 par défaut)
    $days = (int) get_param('days', '30');
    if ($days != 7 && $days != 30 && $days != 90) {
        $days = 30;
    }

    // MÊME périmètre que la liste des tickets
    $scope = ticket_scope('t');
    $w     = implode(' AND ', $scope['where']);
    $args  = $scope['args'];

    // 1) Répartition par statut
    $st = db()->prepare('SELECT t.status AS status, COUNT(*) AS n FROM tickets t WHERE ' . $w . ' GROUP BY t.status');
    $st->execute($args);
    $lignes = $st->fetchAll();

    $byStatus = array('open' => 0, 'in_progress' => 0, 'closed' => 0);
    foreach ($lignes as $ligne) {
        $byStatus[$ligne['status']] = (int) $ligne['n'];
    }

    // 2) Tickets créés sur la période
    $args_periode   = $args;
    $args_periode[] = '-' . $days . ' days';

    $st = db()->prepare("SELECT COUNT(*) FROM tickets t WHERE " . $w . " AND t.created_at >= datetime('now', ?)");
    $st->execute($args_periode);
    $created = (int) $st->fetchColumn();

    // 3) Alerte : priorité haute, non fermés, plus de 7 jours
    $sql = "SELECT COUNT(*) FROM tickets t WHERE " . $w . "
            AND t.priority = 'high' AND t.status != 'closed' AND t.created_at < datetime('now', '-7 days')";
    $st = db()->prepare($sql);
    $st->execute($args);
    $late = (int) $st->fetchColumn();

    render_page('dashboard', array(
        'title'    => 'Tableau de bord',
        'days'     => $days,
        'byStatus' => $byStatus,
        'created'  => $created,
        'late'     => $late,
        'crumbs'   => array(array('Accueil', null), array('Tableau de bord', null))
    ));
}

Flight::route('GET /dashboard', 'page_dashboard');
```

### `app/views/dashboard.php`

```php
<h1>Tableau de bord</h1>

<p>Période :
  <?php foreach (array(7, 30, 90) as $d): ?>
    <?php if ($d == $days): ?>
      <strong><?= $d ?> jours</strong>
    <?php else: ?>
      <a href="?days=<?= $d ?>"><?= $d ?> jours</a>
    <?php endif; ?>
  <?php endforeach; ?>
</p>

<?php if ($late > 0): ?>
  <div class="flash error" role="alert">
    <strong>✖ Alerte :</strong> <?= $late ?> ticket(s) de priorité haute non fermé(s) depuis plus de 7 jours.
    <a href="/tickets?status=open&sort=priority&dir=desc">Voir</a>
  </div>
<?php endif; ?>

<div class="cards">
  <div class="card"><strong><?= $byStatus['open'] ?></strong>Tickets ouverts</div>
  <div class="card"><strong><?= $byStatus['in_progress'] ?></strong>En cours</div>
  <div class="card"><strong><?= $late ?></strong>En retard</div>
  <div class="card"><strong><?= $created ?></strong>Créés (<?= $days ?> j)</div>
</div>

<h2>Répartition par statut</h2>
<?php
// Le plus grand nombre sert de référence (100 %) pour la longueur des barres
$max = 1;
foreach ($byStatus as $n) {
    if ($n > $max) { $max = $n; }
}
?>
<?php foreach (STATUSES as $code => $libelle): ?>
  <?php $largeur = round($byStatus[$code] / $max * 100); ?>
  <div class="bar">
    <span><?= e($libelle) ?> (<?= $byStatus[$code] ?>)</span>
    <div style="width:<?= (int) $largeur ?>%"></div>
  </div>
<?php endforeach; ?>

<p>
  <a class="btn" href="/tickets/new">+ Nouveau ticket</a>
  <a class="btn" href="/tickets?status=open">Voir les tickets ouverts</a>
</p>

<p class="muted">
  Données au <?= date('d/m/Y H:i') ?> — source : table <code>tickets</code>,
  <?php if (is_admin()): ?>tous les tickets<?php else: ?>vos tickets<?php endif; ?>.
</p>
```

---

## Besoin 9 — Profil et paramètres

**💬 Pour échanger :** *Quelles modifications exigent de retaper le mot de passe ?*
→ Les opérations sensibles : **changer le mot de passe** et **changer l'e-mail** (qui sert à la récupération de compte).

### Éléments typiques
- [ ] Informations personnelles (nom)
- [ ] Changement de mot de passe
- [ ] Préférences
- [ ] Langue
- [ ] Notifications

### Pièges à éviter
- [ ] Mot de passe changé sans vérifier l'ancien → `password_verify` sur l'ancien
- [ ] Rôle modifiable depuis le profil → la fonction `action_profile_info` ne lit que `name`, `lang`, `notify_email`
- [ ] Préférences perdues à la déconnexion → stockées **en base**, pas en session
- [ ] E-mail modifié sans vérification → `pending_email` + lien de confirmation envoyé à la nouvelle adresse
- [ ] Paramètres éparpillés → une seule page `/profile`, 3 sections
- [ ] `TODO(TD)` : après un changement de mot de passe, invalider les **autres** sessions (ajouter une colonne `session_version`)

### `app/routes/profile.php`

```php
<?php
// Affiche la page profil (avec d'éventuelles erreurs)
function show_profile($errors = array(), $status = 200) {
    render_page('profile', array(
        'title'  => 'Mon profil',
        'errors' => $errors,
        'crumbs' => array(array('Accueil', '/dashboard'), array('Mon profil', null))
    ), $status);
}

// Lit le mot de passe haché de l'utilisateur connecté
function current_hash() {
    $u = current_user();
    $st = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
    $st->execute(array($u['id']));
    return $st->fetchColumn();
}

function page_profile() {
    require_login();
    show_profile();
}

// ----- Infos + préférences : AUCUN champ "role" n'est lu ici -----
function action_profile_info() {
    require_login();
    $u = current_user();

    $name   = post('name');
    $lang   = post('lang');
    $notify = 0;
    if (post('notify_email') == '1') {
        $notify = 1;
    }

    $errors = array();
    if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
        $errors['name'] = 'Le nom doit contenir entre 2 et 60 caractères.';
    }
    if (!isset(LANGS[$lang])) {
        $errors['lang'] = 'Langue non supportée.';
    }
    if (count($errors) > 0) {
        show_profile($errors, 422);
        return;
    }

    $st = db()->prepare('UPDATE users SET name = ?, lang = ?, notify_email = ? WHERE id = ?');
    $st->execute(array($name, $lang, $notify, $u['id']));

    flash('success', 'Profil mis à jour.');
    redirect('/profile');
}

// ----- Mot de passe : l'ancien est obligatoire -----
function action_profile_password() {
    require_login();
    $u = current_user();

    $ancien  = post_raw('current_password');
    $nouveau = post_raw('new_password');
    $confirm = post_raw('new_password_confirm');

    $errors = array();
    if (!password_verify($ancien, current_hash())) {
        $errors['current_password'] = 'Mot de passe actuel incorrect.';
    }
    if (strlen($nouveau) < 8) {
        $errors['new_password'] = 'Au moins 8 caractères.';
    }
    if ($nouveau != $confirm) {
        $errors['new_password_confirm'] = 'Les deux mots de passe sont différents.';
    }
    if (count($errors) > 0) {
        show_profile($errors, 422);
        return;
    }

    $st = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
    $st->execute(array(password_hash($nouveau, PASSWORD_DEFAULT), $u['id']));

    session_regenerate_id(true);
    flash('success', 'Mot de passe modifié.');
    redirect('/profile');
}

// ----- E-mail : mot de passe + confirmation par lien envoyé à la NOUVELLE adresse -----
function action_profile_email() {
    require_login();
    $u = current_user();

    $nouvelle = strtolower(post('new_email'));
    $errors   = array();

    if (!filter_var($nouvelle, FILTER_VALIDATE_EMAIL)) {
        $errors['new_email'] = 'Adresse e-mail invalide.';
    }
    if (!password_verify(post_raw('email_password'), current_hash())) {
        $errors['email_password'] = 'Mot de passe incorrect.';
    }
    if (count($errors) == 0) {
        $st = db()->prepare('SELECT id FROM users WHERE email = ?');
        $st->execute(array($nouvelle));
        if ($st->fetch()) {
            $errors['new_email'] = 'Cette adresse ne peut pas être utilisée.';
        }
    }
    if (count($errors) > 0) {
        show_profile($errors, 422);
        return;
    }

    $token = bin2hex(random_bytes(16));
    $st = db()->prepare('UPDATE users SET pending_email = ?, verify_token = ? WHERE id = ?');
    $st->execute(array($nouvelle, $token, $u['id']));

    send_mail($nouvelle, 'Confirmez votre nouvelle adresse', 'Cliquez : ' . base_url() . '/verify/' . $token);
    flash('info', "Un lien de confirmation a été envoyé à $nouvelle (voir data/mails.log). L'adresse actuelle reste active en attendant.");
    redirect('/profile');
}

Flight::route('GET /profile',            'page_profile');
Flight::route('POST /profile/info',      'action_profile_info');
Flight::route('POST /profile/password',  'action_profile_password');
Flight::route('POST /profile/email',     'action_profile_email');
```

### `app/views/profile.php`

```php
<h1>Mon profil</h1>

<h2>Informations et préférences</h2>
<form method="post" action="/profile/info" novalidate>
  <?= csrf_field() ?>
  <?= field('name', 'Nom', 'text', $user, $errors) ?>

  <label>Langue
    <select name="lang">
      <?php foreach (LANGS as $code => $libelle): ?>
        <option value="<?= $code ?>" <?= selected($user['lang'], $code) ?>><?= e($libelle) ?></option>
      <?php endforeach; ?>
    </select>
  </label>

  <label>
    <input type="checkbox" name="notify_email" value="1" style="display:inline;width:auto" <?= checked($user['notify_email']) ?>>
    Recevoir les notifications par e-mail
  </label>
  <button>Enregistrer</button>
</form>

<h2>Changer le mot de passe</h2>
<form method="post" action="/profile/password" novalidate>
  <?= csrf_field() ?>
  <?= field('current_password', 'Mot de passe actuel', 'password', array(), $errors) ?>
  <?= field('new_password', 'Nouveau mot de passe', 'password', array(), $errors) ?>
  <?= field('new_password_confirm', 'Confirmer le nouveau mot de passe', 'password', array(), $errors) ?>
  <button>Changer le mot de passe</button>
</form>

<h2>Changer l'adresse e-mail</h2>
<p class="muted">Adresse actuelle : <?= e($user['email']) ?></p>
<form method="post" action="/profile/email" novalidate>
  <?= csrf_field() ?>
  <?= field('new_email', 'Nouvelle adresse e-mail', 'email', array(), $errors) ?>
  <?= field('email_password', 'Mot de passe (confirmation)', 'password', array(), $errors) ?>
  <button>Envoyer le lien de confirmation</button>
</form>
```

---

## Besoin 10 — Retour utilisateur

**💬 Pour échanger :** *Comment l'utilisateur sait-il qu'une action a réussi ?*
→ Un message explicite (texte + icône), visible assez longtemps, au bon endroit — et un message tout aussi clair en cas d'échec.

### Éléments typiques
- [ ] Message de succès (`flash('success', …)`)
- [ ] Message d'erreur (`flash('error', …)` + erreurs par champ)
- [ ] Indicateur de chargement (bouton « Envoi en cours… » dans `app.js`)
- [ ] État « liste vide » (liste, corbeille)
- [ ] Notifications (zone `flash` du layout)

### Pièges à éviter
- [ ] Erreur technique affichée telle quelle → `Flight::map('error', 'page_500');` : page propre + `error_log()`
- [ ] Chargement sans fin → le bouton est réactivé après 15 s
- [ ] Message qui disparaît trop vite → **aucune** disparition automatique, le message reste jusqu'à la page suivante
- [ ] Couleur seule pour signaler → préfixes « ✔ Succès / ✖ Erreur / ℹ Info » + `role="alert"` + champ en erreur marqué `aria-invalid`
- [ ] Aucun retour après une action → vérifier que **chaque** fonction `action_…` finit par un `flash()` ou une vue d'erreur
- [ ] `TODO(TD)` : provoquer volontairement une exception (ex. renommer une table) et vérifier que l'utilisateur ne voit **pas** la trace SQL

> Le code est déjà dans `helpers.php` (`flash`, `take_flash`, `flash_label`), `layout.php`, `app.js` et `index.php`.

---

## Partie C — Validation finale

### Grille de validation (cocher quand tout est vérifié)

| # | Besoin | Vérification rapide | OK |
|---|---|---|---|
| 1 | Authentification | Inscription → mail dans `data/mails.log` → connexion ; 6 mauvais mots de passe → blocage ; `SELECT password_hash FROM users` ne montre que des `$2y$…` | ☐ |
| 2 | Autorisation | Connecté en Alice, ouvrir `/trash` → 403 ; ouvrir le ticket d'un autre par son id → 404 | ☐ |
| 3 | Navigation | `/nimportequoi` → page 404 ; menu d'Alice ≠ menu de l'admin ; fil d'Ariane présent | ☐ |
| 4 | Liste | Tri sur chaque colonne ; recherche ; filtre ; page 2 ; liste vide → message | ☐ |
| 5 | Détail | `/tickets/99999` → 404 propre ; historique affiché ; retour à la liste conserve les filtres | ☐ |
| 6 | Formulaire | Titre vide → message précis + saisie conservée ; double clic → un seul ticket créé | ☐ |
| 7 | Suppression | Confirmation → corbeille → restauration → purge (admin) ; journal à jour | ☐ |
| 8 | Tableau de bord | Total « ouverts » = nombre de lignes de `/tickets?status=open` (pour le même utilisateur) | ☐ |
| 9 | Profil | Changer le mot de passe avec un mauvais ancien → refus ; poster `role=admin` à la main sur `/profile/info` → sans effet | ☐ |
| 10 | Retour utilisateur | Chaque action affiche un message ; provoquer une erreur → page propre sans trace technique | ☐ |

### Tests « à la main » avec `curl` (autorisation)

```bash
# Sans cookie de session : doit rediriger vers /login (302), pas afficher la liste
curl -i http://localhost:8000/tickets

# POST sans jeton CSRF : doit répondre 419
curl -i -X POST http://localhost:8000/tickets -d "title=Test"
```

### Questions finales (à discuter en groupe)
- [ ] Quel besoin est le plus souvent oublié ? Pourquoi ?
- [ ] Quel piège as-tu déjà rencontré dans tes projets ?
- [ ] Parmi les `TODO(TD)`, lequel est le plus important avant une mise en production ?

### Bonus (si le temps le permet)
- [ ] Remplacer la session par un **JWT** (secret en variable d'environnement, expiration 30 min, refresh)
- [ ] Ajouter un export CSV de la liste (en respectant `ticket_scope()`)
- [ ] Ajouter des commentaires sur un ticket (table `comments` + historique)
- [ ] Écrire 3 tests automatisés (PHPUnit) sur `validate_ticket()` et `ticket_scope()`

### Pour aller plus loin : passer à la syntaxe « moderne » (une fois le TD terminé)
Quand tout fonctionne, refactorer **un morceau à la fois** :
- [ ] Remplacer `array(...)` par `[...]`
- [ ] Ajouter des types aux fonctions (`function e(?string $texte): string`)
- [ ] Remplacer les `require_login();` répétés par un **middleware** Flight (`Flight::group(...)`)
- [ ] Remplacer les petites fonctions de route par des **closures** / fonctions fléchées
- [ ] Séparer le code en **classes** (`TicketController`, `TicketRepository`)
