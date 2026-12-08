<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Mot de passe oublié</title>
</head>
<body>
	<h1>Mot de passe oublié</h1>
	<?php foreach ($flashes as $flash): ?>
		<p role="status"><?= e($flash['message']) ?></p>
	<?php endforeach; ?>
	<form method="post" action="/forgot">
		<input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
		<label>Adresse e-mail
			<input type="email" name="email" autocomplete="email" required>
		</label>
		<button type="submit">Envoyer le lien</button>
	</form>
	<p><a href="/login">Retour à la connexion</a></p>
</body>
</html>
