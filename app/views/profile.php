<h1>Mon profil</h1>

<?php foreach ($flashes as $flash): ?>
	<p role="status"><?= e($flash['message']) ?></p>
<?php endforeach; ?>

<?php if (!empty($errors)): ?>
	<ul role="alert">
		<?php foreach ($errors as $message): ?>
			<li><?= e($message) ?></li>
		<?php endforeach; ?>
	</ul>
<?php endif; ?>

<p>Adresse e-mail : <strong><?= e($user['email']) ?></strong></p>
<form method="post" action="/profile">
	<input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
	<label>Nom
		<input name="name" value="<?= e($user['name']) ?>" maxlength="120" autocomplete="name" required>
	</label>
	<button type="submit">Enregistrer le nom</button>
</form>

<h2>Changer le mot de passe</h2>
<form method="post" action="/profile/password">
	<input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
	<label>Mot de passe actuel
		<input type="password" name="current_password" autocomplete="current-password" required>
	</label>
	<label>Nouveau mot de passe
		<input type="password" name="new_password" minlength="15" maxlength="72" autocomplete="new-password" required>
	</label>
	<label>Confirmer le nouveau mot de passe
		<input type="password" name="password_confirm" minlength="15" maxlength="72" autocomplete="new-password" required>
	</label>
	<button type="submit">Mettre à jour le mot de passe</button>
</form>
<p><a href="/dashboard">Retour à l'espace utilisateur</a></p>
