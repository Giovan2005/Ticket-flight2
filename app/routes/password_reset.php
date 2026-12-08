<?php
function find_password_reset($token) {
    if (!is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/', $token)) {
        return null;
    }

    $st = db()->prepare(
        'SELECT id, user_id FROM password_resets '
        . 'WHERE token_hash = ? AND used_at IS NULL AND expires_at > CURRENT_TIMESTAMP'
    );
    $st->execute(array(hash('sha256', $token)));
    return $st->fetch() ?: null;
}

function send_password_reset_email($email, $token) {
    $baseUrl = getenv('APP_BASE_URL');
    $mailFrom = getenv('APP_MAIL_FROM');
    if (!$baseUrl || !filter_var($baseUrl, FILTER_VALIDATE_URL)
        || !$mailFrom || !filter_var($mailFrom, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $scheme = parse_url($baseUrl, PHP_URL_SCHEME);
    if (!in_array($scheme, array('http', 'https'), true)) {
        return false;
    }

    $link = rtrim($baseUrl, '/') . '/reset?token=' . rawurlencode($token);
    $body = "Une demande de reinitialisation a ete faite pour ce compte.\n\n";
    $body .= "Ouvrez ce lien dans l'heure :\n" . $link . "\n\n";
    $body .= "Si vous n'etes pas a l'origine de cette demande, ignorez ce message.\n";
    $headers = array(
        'From: ' . $mailFrom,
        'Content-Type: text/plain; charset=UTF-8'
    );

    return @mail($email, 'Reinitialisation du mot de passe', $body, implode("\r\n", $headers));
}

function page_forgot_password() {
    Flight::render('forgot', array('flashes' => take_flash()));
}

function action_forgot_password() {
    if (!valid_csrf(post('_csrf'))) {
        Flight::halt(403, 'Formulaire expire. Rechargez la page et recommencez.');
    }

    $email = strtolower(post('email'));
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $st = db()->prepare('SELECT id FROM users WHERE email = ?');
        $st->execute(array($email));
        $user = $st->fetch();
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $st = db()->prepare('DELETE FROM password_resets WHERE user_id = ?');
            $st->execute(array($user['id']));
            $st = db()->prepare(
                "INSERT INTO password_resets (user_id, token_hash, expires_at) "
                . "VALUES (?, ?, datetime('now', '+1 hour'))"
            );
            $st->execute(array($user['id'], hash('sha256', $token)));
            audit_log('password_reset_requested', 'user', (int) $user['id']);
            if (!send_password_reset_email($email, $token)) {
                error_log('Password reset email delivery is not configured or failed.');
            }
        }
    }

    flash('success', 'Si un compte correspond à cette adresse, un lien de réinitialisation sera envoyé.');
    redirect('/forgot');
}

function page_password_reset() {
    $token = isset($_GET['token']) && is_string($_GET['token']) ? $_GET['token'] : '';
    if (!find_password_reset($token)) {
        Flight::response()->status(400);
        Flight::render('reset', array(
            'token' => '',
            'errors' => array('form' => 'Ce lien est invalide ou a expiré.'),
            'flashes' => array()
        ));
        return;
    }

    Flight::render('reset', array('token' => $token, 'errors' => array(), 'flashes' => array()));
}

function action_password_reset() {
    if (!valid_csrf(post('_csrf'))) {
        Flight::halt(403, 'Formulaire expire. Rechargez la page et recommencez.');
    }

    $token = post_raw('token');
    $reset = find_password_reset($token);
    if (!$reset) {
        Flight::response()->status(400);
        Flight::render('reset', array(
            'token' => '',
            'errors' => array('form' => 'Ce lien est invalide ou a expiré.'),
            'flashes' => array()
        ));
        return;
    }

    $password = post_raw('password');
    $confirmation = post_raw('password_confirm');
    $errors = array();
    if (!valid_password($password)) {
        $errors['password'] = 'Utilisez au moins 15 caracteres et au plus 72 octets.';
    }
    if ($password !== $confirmation) {
        $errors['password_confirm'] = 'Les mots de passe ne correspondent pas.';
    }
    if (count($errors) > 0) {
        Flight::render('reset', array('token' => $token, 'errors' => $errors, 'flashes' => array()));
        return;
    }

    $pdo = db();
    $pdo->beginTransaction();
    $st = $pdo->prepare(
        'UPDATE password_resets SET used_at = CURRENT_TIMESTAMP '
        . 'WHERE id = ? AND used_at IS NULL AND expires_at > CURRENT_TIMESTAMP'
    );
    $st->execute(array($reset['id']));
    if ($st->rowCount() !== 1) {
        $pdo->rollBack();
        Flight::response()->status(400);
        Flight::render('reset', array(
            'token' => '',
            'errors' => array('form' => 'Ce lien est invalide ou a expiré.'),
            'flashes' => array()
        ));
        return;
    }

    $st = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
    $st->execute(array(password_hash($password, PASSWORD_DEFAULT), $reset['user_id']));
    $st = $pdo->prepare('DELETE FROM password_resets WHERE user_id = ? AND id <> ?');
    $st->execute(array($reset['user_id'], $reset['id']));
    audit_log('password_reset_completed', 'user', (int) $reset['user_id']);
    $pdo->commit();

    flash('success', 'Mot de passe modifié. Vous pouvez vous connecter.');
    redirect('/login');
}

Flight::route('GET /forgot', 'page_forgot_password');
Flight::route('POST /forgot', 'action_forgot_password');
Flight::route('GET /reset', 'page_password_reset');
Flight::route('POST /reset', 'action_password_reset');