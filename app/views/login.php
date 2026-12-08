<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion</title>
</head>
<body>
    <h1>Connexion</h1>

    <?php foreach ($flashes as $flash): ?>
        <p role="status"><?= e($flash['message']) ?></p>
    <?php endforeach; ?>

    <?php if (!empty($errors)): ?>
        <ul>
            <?php foreach ($errors as $message): ?>
                <li><?= e($message) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" action="/login">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <label>E-mail
            <input type="email" name="email" value="<?= e($old['email']) ?>" required>
        </label>
        <label>Mot de passe
            <input type="password" name="password" required>
        </label>
        <button type="submit">Se connecter</button>
    </form>
    <p><a href="/register">Creer un compte</a> | <a href="/forgot">Mot de passe oublié</a></p>
</body>
</html>
