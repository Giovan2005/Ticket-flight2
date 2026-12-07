<div class="tickets-heading">
  <h1>Tickets</h1>
  <span><?= (int) $total ?> resultat<?= $total > 1 ? 's' : '' ?></span>
  <a class="btn" href="/tickets/new">Nouveau ticket</a>
</div>

<form method="get" action="/tickets" class="ticket-filters">
  <label>
    Recherche
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Titre ou description">
  </label>
  <label>
    Statut
    <select name="status">
      <option value="">Tous les statuts</option>
      <?php foreach (STATUSES as $code => $label): ?>
        <option value="<?= e($code) ?>"<?= $status === $code ? ' selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <button type="submit">Filtrer</button>
</form>

<?php if (count($tickets) === 0): ?>
  <div class="empty">
    Aucun ticket ne correspond a votre recherche.
  </div>
<?php else: ?>
  <div class="table-wrapper">
    <table>
      <thead>
        <tr>
          <th><?= sort_link('title', 'Titre', $sort, $dir) ?></th>
          <th><?= sort_link('status', 'Statut', $sort, $dir) ?></th>
          <th><?= sort_link('priority', 'Priorite', $sort, $dir) ?></th>
          <th><?= sort_link('author', 'Auteur', $sort, $dir) ?></th>
          <th><?= sort_link('created_at', 'Cree le', $sort, $dir) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($tickets as $ticket): ?>
          <tr>
            <td><a href="/tickets/<?= (int) $ticket['id'] ?>"><?= e($ticket['title']) ?></a></td>
            <td><?= e(isset(STATUSES[$ticket['status']]) ? STATUSES[$ticket['status']] : $ticket['status']) ?></td>
            <td><?= e(isset(PRIORITIES[$ticket['priority']]) ? PRIORITIES[$ticket['priority']] : $ticket['priority']) ?></td>
            <td><?= e($ticket['author']) ?></td>
            <td><?= e(substr($ticket['created_at'], 0, 10)) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="pager">
    <?php if ($page > 1): ?>
      <a href="<?= e(url_with(array('page' => $page - 1))) ?>">Precedent</a>
    <?php endif; ?>
    <span>Page <?= (int) $page ?> / <?= (int) $pages ?></span>
    <?php if ($page < $pages): ?>
      <a href="<?= e(url_with(array('page' => $page + 1))) ?>">Suivant</a>
    <?php endif; ?>
  </div>
<?php endif; ?>