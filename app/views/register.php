<section class="auth-card auth-card-wide">
<div class="auth-mark" aria-hidden="true">T</div>
<h1>Créer votre compte</h1>
<p class="auth-intro">Rejoignez Ticketo pour organiser et suivre vos demandes.</p>

<?php if (!empty($errors)): ?>
    <ul role="alert">
        <?php foreach ($errors as $message): ?>
            <li><?= e($message) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form method="post" action="/register" class="auth-form">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <label>Nom
        <input name="name" value="<?= e($old['name']) ?>" autocomplete="name" required>
    </label>
    <label>E-mail
        <input type="email" name="email" value="<?= e($old['email']) ?>" autocomplete="email" required>
    </label>
    <label>Mot de passe
        <input type="password" name="password" minlength="15" maxlength="72" autocomplete="new-password" required>
    </label>
    <label>Confirmer le mot de passe
        <input type="password" name="password_confirm" minlength="15" maxlength="72" autocomplete="new-password" required>
    </label>
    <button type="submit">Créer mon compte</button>
</form>
<p class="auth-footer">Vous avez déjà un compte ? <a href="/login">Se connecter</a></p>
</section>
