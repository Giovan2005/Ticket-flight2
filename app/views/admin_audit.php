<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Journal d'audit</title>
</head>
<body>
    <h1>Journal d'audit</h1>
    <table>
        <thead>
            <tr><th>Date</th><th>Compte</th><th>Action</th><th>Cible</th><th>Détails</th></tr>
        </thead>
        <tbody>
            <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?= e($log['created_at']) ?></td>
                    <td><?= e($log['actor_name'] ?? 'Compte supprimé') ?></td>
                    <td><?= e($log['action']) ?></td>
                    <td><?= e(trim(($log['entity_type'] ?? '') . ' ' . ($log['entity_id'] ?? ''))) ?></td>
                    <td><?= e($log['details'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <p><a href="/admin/users">Gestion des comptes</a> | <a href="/dashboard">Retour</a></p>
</body>
</html>