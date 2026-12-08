<h1>Bienvenue, <?= e($user['name']) ?></h1>
<p>Rôle : <strong><?= e($user['role']) ?></strong></p>
<div class="dashboard-grid">
    <article class="stat-card">
        <span>Compte</span>
        <strong>Profil</strong>
        <a href="/profile">Gérer mon profil</a>
    </article>
    <?php if (in_array($user['role'], array('manager', 'admin'), true)): ?>
        <article class="stat-card">
            <span>Administration</span>
            <strong>Corbeille</strong>
            <a href="/trash">Voir les éléments archivés</a>
        </article>
    <?php endif; ?>
    <?php if ($user['role'] === 'admin'): ?>
        <article class="stat-card">
            <span>Administration</span>
            <strong>Comptes</strong>
            <a href="/admin/users">Gérer les utilisateurs</a>
        </article>
        <article class="stat-card">
            <span>Sécurité</span>
            <strong>Audit</strong>
            <a href="/admin/audit">Consulter le journal</a>
        </article>
    <?php endif; ?>
</div>
<?php foreach ($flashes as $flash): ?>
    <p role="status"><?= e($flash['message']) ?></p>
<?php endforeach; ?>
