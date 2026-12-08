<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des comptes</title>
</head>
<body>
    <h1>Gestion des comptes</h1>

    <?php foreach ($flashes as $flash): ?>
        <p role="status"><?= e($flash['message']) ?></p>
    <?php endforeach; ?>

    <table>
        <thead>
            <tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Créé le</th><th>Action</th></tr>
        </thead>
        <tbody>
            <?php foreach ($users as $account): ?>
                <tr>
                    <td><?= e($account['name']) ?></td>
                    <td><?= e($account['email']) ?></td>
                    <td><?= e($account['role']) ?></td>
                    <td><?= e($account['created_at']) ?></td>
                    <td>
                        <?php if ((int) $account['id'] !== (int) $currentUser['id']): ?>
                            <form method="post" action="/admin/users/<?= e($account['id']) ?>/role">
                                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                <label>Rôle pour <?= e($account['name']) ?>
                                    <select name="role">
                                        <?php foreach (array('user', 'manager', 'admin') as $role): ?>
                                            <option value="<?= e($role) ?>" <?= $account['role'] === $role ? 'selected' : '' ?>><?= e($role) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <button type="submit">Enregistrer</button>
                            </form>
                        <?php else: ?>
                            Votre propre rôle ne peut pas être modifié ici.
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <p><a href="/admin/audit">Journal d'audit</a> | <a href="/dashboard">Retour</a></p>
</body>
</html>