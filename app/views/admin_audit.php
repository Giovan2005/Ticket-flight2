<h1>Journal d'audit</h1>
<div class="table-wrapper">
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
</div>
<p><a href="/admin/users">Gestion des comptes</a> · <a href="/dashboard">Retour</a></p>