<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace utilisateur</title>
</head>
<body>
    <h1>Bienvenue, <?= e($user['name']) ?></h1>
    <p>Role : <?= e($user['role']) ?></p>
    <p><a href="/profile">Mon profil</a></p>
    <?php if (in_array($user['role'], array('manager', 'admin'), true)): ?>
        <p><a href="/trash">Corbeille</a></p>
    <?php endif; ?>
    <?php if ($user['role'] === 'admin'): ?>
        <p><a href="/admin/users">Comptes</a> | <a href="/admin/audit">Journal d'audit</a></p>
    <?php endif; ?>
    <?php foreach ($flashes as $flash): ?>
        <p role="status"><?= e($flash['message']) ?></p>
    <?php endforeach; ?>
    <form method="post" action="/logout">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <button type="submit">Se deconnecter</button>
    </form>
</body>
</html>
