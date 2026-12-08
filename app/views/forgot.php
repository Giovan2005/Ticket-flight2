<section class="auth-card">
<div class="auth-mark" aria-hidden="true">?</div>
<h1>Réinitialiser votre mot de passe</h1>
<p class="auth-intro">Indiquez l’adresse e-mail associée à votre compte. Nous vous enverrons un lien de réinitialisation.</p>
<?php foreach ($flashes as $flash): ?>
	<p class="auth-message" role="status"><?= e($flash['message']) ?></p>
<?php endforeach; ?>
<form method="post" action="/forgot" class="auth-form">
	<input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
	<label>Adresse e-mail
		<input type="email" name="email" autocomplete="email" required>
	</label>
	<button type="submit">Envoyer le lien</button>
</form>
<p class="auth-footer"><a href="/login">Retour à la connexion</a></p>
</section>
