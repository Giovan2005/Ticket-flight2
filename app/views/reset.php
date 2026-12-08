<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Réinitialiser le mot de passe</title>
</head>
<body>
	<h1>Réinitialiser le mot de passe</h1>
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
	<?php if ($token !== ''): ?>
		<form method="post" action="/reset">
			<input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
			<input type="hidden" name="token" value="<?= e($token) ?>">
			<label>Nouveau mot de passe
				<input type="password" name="password" minlength="15" maxlength="72" autocomplete="new-password" required>
			</label>
			<label>Confirmer le mot de passe
				<input type="password" name="password_confirm" minlength="15" maxlength="72" autocomplete="new-password" required>
			</label>
			<button type="submit">Enregistrer</button>
		</form>
	<?php endif; ?>
	<p><a href="/forgot">Demander un nouveau lien</a></p>
</body>
</html>
