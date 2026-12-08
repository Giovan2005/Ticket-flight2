<article class="ticket-detail">
  <h1><?= e($t['title']) ?></h1>

  <dl>
    <dt>Statut</dt>
    <dd><?= e(isset(STATUSES[$t['status']]) ? STATUSES[$t['status']] : $t['status']) ?></dd>
    <dt>Priorite</dt>
    <dd><?= e(isset(PRIORITIES[$t['priority']]) ? PRIORITIES[$t['priority']] : $t['priority']) ?></dd>
    <dt>Auteur</dt>
    <dd><?= e($t['author']) ?></dd>
    <dt>Cre le</dt>
    <dd><?= e($t['created_at']) ?></dd>
    <dt>Description</dt>
    <dd>
      <?php if ($t['description'] === ''): ?>
        <em>Aucune description.</em>
      <?php else: ?>
        <?= nl2br(e($t['description'])) ?>
      <?php endif; ?>
    </dd>
  </dl>

  <?php if (can_touch($t)): ?>
    <p>
      <a class="btn" href="/tickets/<?= (int) $t['id'] ?>/edit">Modifier</a>
      <a class="btn danger" href="/tickets/<?= (int) $t['id'] ?>/delete">Supprimer</a>
    </p>
  <?php endif; ?>

  <h2>Historique</h2>
  <?php if (count($history) === 0): ?>
    <p class="muted">Aucune action enregistree.</p>
  <?php else: ?>
    <ul>
      <?php foreach ($history as $entry): ?>
        <li>
          <?= e($entry['created_at']) ?> -
          <strong><?= e(isset($entry['who']) ? $entry['who'] : 'Utilisateur inconnu') ?></strong> :
          <?= e($entry['action']) ?>
          <?php if ($entry['details'] !== ''): ?>
            (<?= e($entry['details']) ?>)
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <p><a href="<?= e($back) ?>">Retour a la liste</a></p>
</article>