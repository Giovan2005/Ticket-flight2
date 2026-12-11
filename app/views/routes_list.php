<div class="page-heading">
  <div>
    <h1>Trajets</h1>
    <p>Gérez les liaisons proposées par la billetterie.</p>
  </div>
  <a class="btn" href="/routes/new">Ajouter un trajet</a>
</div>

<?php if (!$routes): ?>
  <div class="empty">
    Aucun trajet n'est configuré.
    <a href="/routes/new">Ajouter le premier trajet</a>.
  </div>
<?php else: ?>
  <div class="table-wrapper">
    <table>
      <thead>
        <tr><th>Départ</th><th>Arrivée</th><th>Durée indicative</th><th>Départs associés</th><th>État</th><th>Actions</th></tr>
      </thead>
      <tbody>
      <?php foreach ($routes as $route): ?>
        <tr>
          <td><?= e($route['origin']) ?></td>
          <td><?= e($route['destination']) ?></td>
          <td><?= $route['duration_minutes'] === null ? '—' : (int) $route['duration_minutes'] . ' min' ?></td>
          <td><?= (int) $route['departure_count'] ?></td>
          <td><?= (int) $route['active'] === 1 ? 'Active' : 'Désactivée' ?></td>
          <td>
            <a href="/routes/<?= (int) $route['id'] ?>/edit">Modifier</a>
            · <a href="/departures?origin=<?= rawurlencode($route['origin']) ?>">Voir les départs</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
