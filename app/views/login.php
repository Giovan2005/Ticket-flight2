<section class="auth-card">
<div class="auth-mark" aria-hidden="true">T</div>
<h1>Heureux de vous revoir</h1>
<p class="auth-intro">Connectez-vous pour retrouver votre espace de travail.</p>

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

<form method="post" action="/login" class="auth-form">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <label>E-mail
        <input type="email" name="email" value="<?= e($old['email']) ?>" autocomplete="email" required>
    </label>
    <label>Mot de passe
        <input type="password" name="password" autocomplete="current-password" required>
    </label>
    <button type="submit">Se connecter</button>
</form>
<p class="auth-footer">Pas encore de compte ? <a href="/register">Créer un compte</a></p>
<p class="auth-help"><a href="/forgot">Mot de passe oublié ?</a></p>
</section>
