<?php
function page_register() {
    Flight::render('register', array(
        'errors' => array(),
        'old' => array('name' => '', 'email' => '')
    ));
}

function action_register() {
    if (!valid_csrf(post('_csrf'))) {
        Flight::response()->status(403);
        echo 'Formulaire expire. Rechargez la page et recommencez.';
        return;
    }

    $name = post('name');
    $email = strtolower(post('email'));
    $password = post_raw('password');
    $confirmation = post_raw('password_confirm');
    $old = array('name' => $name, 'email' => $email);
    $errors = array();

    if ($name === '') {
        $errors['name'] = 'Le nom est obligatoire.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Adresse e-mail invalide.';
    }
    if (!valid_password($password)) {
        $errors['password'] = 'Utilisez au moins 15 caracteres et au plus 72 octets.';
    }
    if ($password !== $confirmation) {
        $errors['password_confirm'] = 'Les mots de passe ne correspondent pas.';
    }

    if (count($errors) === 0) {
        $check = db()->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute(array($email));
        if ($check->fetch()) {
            $errors['email'] = 'Impossible de créer le compte avec ces informations.';
        }
    }

    if (count($errors) > 0) {
        Flight::render('register', array('errors' => $errors, 'old' => $old));
        return;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insert = db()->prepare(
        'INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)'
    );
    $insert->execute(array($name, $email, $hash, 'user'));
    audit_log('user_registered', 'user', (int) db()->lastInsertId());

    flash('success', 'Compte cree. Vous pouvez maintenant vous connecter.');
    redirect('/login');
}


function page_login() {
    Flight::render('login', array(
        'errors' => array(),
        'old' => array('email' => ''),
        'flashes' => take_flash()
    ));
}

function action_login() {
    if (!valid_csrf(post('_csrf'))) {
        Flight::response()->status(403);
        echo 'Formulaire expire. Rechargez la page et recommencez.';
        return;
    }

    $email = strtolower(post('email'));
    $password = post_raw('password');
    $st = db()->prepare('SELECT id, password_hash FROM users WHERE email = ?');
    $st->execute(array($email));
    $user = $st->fetch();
    $passwordHash = $user
        ? $user['password_hash']
        : '$2y$10$a0nU2ewcDhjZP4ypjGal9e2swFxBZp7FCg.WGE7TA/.5f7OMdWsJW';
    $passwordValid = password_verify($password, $passwordHash);

    if (!$user || !$passwordValid) {
        Flight::response()->status(401);
        audit_log('login_failed');
        Flight::render('login', array(
            'errors' => array('form' => 'Adresse e-mail ou mot de passe incorrect.'),
            'old' => array('email' => $email),
            'flashes' => array()
        ));
        return;
    }

    session_regenerate_id(true);
    $_SESSION['uid'] = $user['id'];
    $_SESSION['last'] = time();
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    audit_log('login_succeeded', 'user', (int) $user['id']);
    flash('success', 'Connexion reussie.');
    redirect('/dashboard');
}

function action_logout() {
    if (!valid_csrf(post('_csrf'))) {
        Flight::response()->status(403);
        echo 'Formulaire expire. Rechargez la page et recommencez.';
        return;
    }

    $userId = isset($_SESSION['uid']) ? (int) $_SESSION['uid'] : null;
    audit_log('logout', 'user', $userId);
    destroy_session();
    redirect('/login');
}

function page_dashboard() {
    require_login();
    Flight::render('home', array('user' => current_user(), 'flashes' => take_flash()));
}

Flight::route('GET /login', 'page_login');
Flight::route('POST /login', 'action_login');
Flight::route('POST /logout', 'action_logout');
Flight::route('GET /dashboard', 'page_dashboard');

Flight::route('GET /register', 'page_register');
Flight::route('POST /register', 'action_register');

function page_logout() {
    unset($_SESSION['user'], $_SESSION['uid'], $_SESSION['last']);
    flash('success', 'Vous êtes déconnecté.');
    redirect('/login');
}

function action_logout() {
    page_logout();
}

Flight::route('POST /logout', 'action_logout');
