<section class="auth-card">
<div class="auth-mark" aria-hidden="true">T</div>
<h1>Choisir un nouveau mot de passe</h1>
<p class="auth-intro">Créez un mot de passe sécurisé pour votre compte.</p>
<?php foreach ($flashes as $flash): ?>
	<p class="auth-message" role="status"><?= e($flash['message']) ?></p>
<?php endforeach; ?>
<?php if (!empty($errors)): ?>
	<ul role="alert">
		<?php foreach ($errors as $message): ?>
			<li><?= e($message) ?></li>
		<?php endforeach; ?>
	</ul>
<?php endif; ?>
<?php if ($token !== ''): ?>
	<form method="post" action="/reset" class="auth-form">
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
<p class="auth-footer"><a href="/forgot">Demander un nouveau lien</a></p>
</section>
