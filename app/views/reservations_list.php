<div class="page-heading">
  <div>
    <h1><?= e($title) ?></h1>
    <p><?= (int) $total ?> réservation<?= $total === 1 ? '' : 's' ?>.</p>
  </div>
</div>

<form method="get" action="/reservations" class="filter-form">
  <label>Recherche (contact ou trajet)
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Nom, départ ou arrivée">
  </label>
  <label>Statut
    <select name="status">
      <option value="">Tous les statuts</option>
      <?php foreach (array('pending' => 'En attente', 'confirmed' => 'Confirmée', 'cancelled' => 'Annulée') as $key => $label): ?>
        <option value="<?= e($key) ?>"<?= $status === $key ? ' selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <button type="submit">Filtrer</button>
</form>

<?php if (!$reservations): ?>
  <div class="empty">Aucune réservation ne correspond à ces critères.</div>
<?php else: ?>
  <div class="table-wrapper">
    <table>
      <thead>
        <tr>
          <th><?= sort_link('created_at', 'Réservation', $sort, $dir) ?></th>
          <th><?= sort_link('departure_at', 'Départ', $sort, $dir) ?></th>
          <th><?= sort_link('customer', 'Contact', $sort, $dir) ?></th>
          <th>Billets</th>
          <th><?= sort_link('total_amount', 'Total', $sort, $dir) ?></th>
          <th><?= sort_link('status', 'Statut', $sort, $dir) ?></th>
          <th>Paiement</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($reservations as $reservation): ?>
        <tr>
          <td><a href="/reservations/<?= (int) $reservation['id'] ?>">#<?= (int) $reservation['id'] ?></a><br><?= e(date('d/m/Y H:i', strtotime($reservation['created_at']))) ?></td>
          <td><?= e($reservation['origin']) ?> → <?= e($reservation['destination']) ?><br><?= e(date('d/m/Y H:i', strtotime($reservation['departure_at']))) ?></td>
          <td><?= e($reservation['customer_name']) ?></td>
          <td><?= (int) $reservation['ticket_count'] ?></td>
          <td><?= number_format((int) $reservation['total_amount'], 0, ',', ' ') ?> Ar</td>
          <td><?= e(array('pending' => 'En attente', 'confirmed' => 'Confirmée', 'cancelled' => 'Annulée')[$reservation['status']]) ?></td>
          <td><?= $reservation['payment_status'] === 'paid' ? 'Payé (manuel)' : 'Non payé' ?></td>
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
