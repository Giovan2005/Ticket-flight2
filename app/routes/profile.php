<?php
function page_profile() {
	$user = require_login();
	Flight::render('profile', array(
		'user' => $user,
		'errors' => array(),
		'flashes' => take_flash()
	));
}

function action_profile_update() {
	$user = require_login();
	if (!valid_csrf(post('_csrf'))) {
		Flight::halt(403, 'Formulaire expire. Rechargez la page et recommencez.');
	}

	$name = post('name');
	if ($name === '' || strlen($name) > 120) {
		Flight::render('profile', array(
			'user' => $user,
			'errors' => array('name' => 'Le nom est obligatoire et ne peut pas dépasser 120 octets.'),
			'flashes' => array()
		));
		return;
	}

	$st = db()->prepare('UPDATE users SET name = ? WHERE id = ?');
	$st->execute(array($name, $user['id']));
	audit_log('profile_name_updated', 'user', (int) $user['id']);
	flash('success', 'Profil mis à jour.');
	redirect('/profile');
}

function action_profile_password() {
	$user = require_login();
	if (!valid_csrf(post('_csrf'))) {
		Flight::halt(403, 'Formulaire expire. Rechargez la page et recommencez.');
	}

	$currentPassword = post_raw('current_password');
	$newPassword = post_raw('new_password');
	$confirmation = post_raw('password_confirm');
	$st = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
	$st->execute(array($user['id']));
	$row = $st->fetch();
	$errors = array();

	if (!$row || !password_verify($currentPassword, $row['password_hash'])) {
		$errors['current_password'] = 'Le mot de passe actuel est incorrect.';
	}
	if (!valid_password($newPassword)) {
		$errors['new_password'] = 'Utilisez au moins 15 caracteres et au plus 72 octets.';
	}
	if ($newPassword !== $confirmation) {
		$errors['password_confirm'] = 'Les mots de passe ne correspondent pas.';
	}

	if (count($errors) > 0) {
		Flight::render('profile', array(
			'user' => $user,
			'errors' => $errors,
			'flashes' => array()
		));
		return;
	}

	$hash = password_hash($newPassword, PASSWORD_DEFAULT);
	$st = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
	$st->execute(array($hash, $user['id']));
	$st = db()->prepare('DELETE FROM password_resets WHERE user_id = ?');
	$st->execute(array($user['id']));

	session_regenerate_id(true);
	$_SESSION['csrf'] = bin2hex(random_bytes(32));
	$_SESSION['last'] = time();
	audit_log('password_changed', 'user', (int) $user['id']);
	flash('success', 'Mot de passe modifié.');
	redirect('/profile');
}

Flight::route('GET /profile', 'page_profile');
Flight::route('POST /profile', 'action_profile_update');
Flight::route('POST /profile/password', 'action_profile_password');
