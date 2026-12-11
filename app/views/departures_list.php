<div class="page-heading">
  <div>
    <h1>Départs taxi-brousse</h1>
    <p><?= (int) $total ?> départ<?= $total === 1 ? '' : 's' ?> trouvé<?= $total === 1 ? '' : 's' ?>.</p>
  </div>
  <?php if ($isManager): ?>
    <div class="actions">
      <a class="btn secondary" href="/routes">Gérer les trajets</a>
      <a class="btn" href="/departures/new">Ajouter un départ</a>
    </div>
  <?php endif; ?>
</div>

<form method="get" action="/departures" class="filter-form">
  <label>Départ
    <input name="origin" value="<?= e($origin) ?>" maxlength="80" placeholder="Ville de départ">
  </label>
  <label>Arrivée
    <input name="destination" value="<?= e($destination) ?>" maxlength="80" placeholder="Ville d'arrivée">
  </label>
  <label>Date
    <input type="date" name="date" value="<?= e($date) ?>">
  </label>
  <label>Recherche
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Ville de départ ou d'arrivée">
  </label>
  <?php if ($isManager): ?>
    <label>État
      <select name="status">
        <?php foreach (array('scheduled' => 'Prévu', 'cancelled' => 'Annulé', 'completed' => 'Terminé') as $key => $label): ?>
          <option value="<?= e($key) ?>"<?= $status === $key ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  <?php endif; ?>
  <button type="submit">Rechercher</button>
</form>

<?php if (!$departures): ?>
  <div class="empty">
    Aucun départ ne correspond à ces critères.
    <?php if ($q !== '' || $origin !== '' || $destination !== '' || $date !== ''): ?>
      <a href="/departures">Effacer les filtres</a>.
    <?php endif; ?>
  </div>
<?php else: ?>
  <div class="table-wrapper">
    <table>
      <thead>
        <tr>
          <th><?= sort_link('origin', 'Départ', $sort, $dir) ?></th>
          <th><?= sort_link('destination', 'Arrivée', $sort, $dir) ?></th>
          <th><?= sort_link('departure_at', 'Date et heure', $sort, $dir) ?></th>
          <th><?= sort_link('fare_amount', 'Tarif', $sort, $dir) ?></th>
          <th><?= sort_link('available_seats', 'Places restantes', $sort, $dir) ?></th>
          <?php if ($isManager): ?><th>État</th><?php endif; ?>
          <th>Détail</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($departures as $departure): ?>
        <tr>
          <td><?= e($departure['origin']) ?></td>
          <td><?= e($departure['destination']) ?></td>
          <td><?= e(date('d/m/Y H:i', strtotime($departure['departure_at']))) ?></td>
          <td><?= number_format((int) $departure['fare_amount'], 0, ',', ' ') ?> Ar</td>
          <td><?= max(0, (int) $departure['available_seats']) ?> / <?= (int) $departure['capacity'] ?></td>
          <?php if ($isManager): ?><td><?= e($departure['status']) ?></td><?php endif; ?>
          <td><a href="/departures/<?= (int) $departure['id'] ?>">Consulter</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <nav class="pager" aria-label="Pagination">
    <?php if ($page > 1): ?><a href="<?= e(url_with(array('page' => $page - 1))) ?>">Précédent</a><?php endif; ?>
    <span>Page <?= (int) $page ?> / <?= (int) $pages ?></span>
    <?php if ($page < $pages): ?><a href="<?= e(url_with(array('page' => $page + 1))) ?>">Suivant</a><?php endif; ?>
  </nav>
<?php endif; ?>
