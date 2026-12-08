<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription</title>
</head>
<body>
    <h1>Creer un compte</h1>

    <?php if (!empty($errors)): ?>
        <ul>
            <?php foreach ($errors as $message): ?>
                <li><?= e($message) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" action="/register">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <label>Nom
            <input name="name" value="<?= e($old['name']) ?>" required>
        </label>
        <label>E-mail
            <input type="email" name="email" value="<?= e($old['email']) ?>" required>
        </label>
        <label>Mot de passe
            <input type="password" name="password" minlength="15" maxlength="72" required>
        </label>
        <label>Confirmer le mot de passe
            <input type="password" name="password_confirm" minlength="15" maxlength="72" required>
        </label>
        <button type="submit">Creer mon compte</button>
    </form>
</body>
</html>
