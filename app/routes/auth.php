<?php
function page_register() {
    Flight::render('register', array(
        'errors' => array(),
        'old' => array('name' => '', 'email' => '')
    ));
}

function action_register() {
    if (!valid_csrf(post('_csrf'))) {
        http_response_code(419);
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
    if (strlen($password) < 8) {
        $errors['password'] = 'Le mot de passe doit contenir au moins 8 caracteres.';
    }
    if ($password !== $confirmation) {
        $errors['password_confirm'] = 'Les mots de passe ne correspondent pas.';
    }

    if (count($errors) === 0) {
        $check = db()->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute(array($email));
        if ($check->fetch()) {
            $errors['email'] = 'Cette adresse e-mail est deja utilisee.';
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

    flash('success', 'Compte cree. Vous pouvez maintenant vous connecter.');
    redirect('/login');
}

Flight::route('GET /register', 'page_register');
Flight::route('POST /register', 'action_register');
