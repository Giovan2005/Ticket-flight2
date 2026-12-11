<div class="page-heading">
  <div>
    <h1>Tableau de bord</h1>
    <p><?= $manager ? 'Suivi global de la billetterie.' : 'Suivi de vos réservations.' ?></p>
  </div>
  <a class="btn" href="/departures">Voir les départs</a>
</div>

<div class="dashboard-grid">
  <article class="stat-card">
    <span>Réservations en attente</span>
    <strong><?= (int) $stats['pending'] ?></strong>
    <a href="/reservations?status=pending">Consulter</a>
  </article>
  <article class="stat-card">
    <span>Réservations confirmées</span>
    <strong><?= (int) $stats['confirmed'] ?></strong>
    <a href="/reservations?status=confirmed">Consulter</a>
  </article>
  <article class="stat-card">
    <span>Billets confirmés — départs aujourd'hui</span>
    <strong><?= (int) $stats['today_tickets'] ?></strong>
    <a href="/reservations">Voir les réservations</a>
  </article>
  <article class="stat-card">
    <span>Annulations</span>
    <strong><?= (int) $stats['cancelled'] ?></strong>
    <a href="/reservations?status=cancelled">Consulter</a>
  </article>
</div>

<?php if ($manager): ?>
  <h2>Activité de la journée</h2>
  <div class="dashboard-grid">
    <article class="stat-card">
      <span>Départs prévus aujourd'hui</span>
      <strong><?= (int) $stats['today_departures'] ?></strong>
    </article>
    <article class="stat-card">
      <span>Places restantes aujourd'hui</span>
      <strong><?= (int) $stats['available_seats'] ?></strong>
    </article>
    <article class="stat-card">
      <span>Montant confirmé et payé</span>
      <strong><?= number_format((int) $stats['paid_amount'], 0, ',', ' ') ?> Ar</strong>
      <small>Somme des réservations confirmées dont le paiement a été enregistré manuellement.</small>
    </article>
  </div>
<?php endif; ?>

<h2>Billets confirmés sur les 7 derniers jours</h2>
<div class="chart-card" role="img" aria-label="Nombre de billets confirmés chaque jour durant les sept derniers jours">
  <?php foreach ($dailySales as $day => $count): ?>
    <?php $width = (int) round(($count / $dailySalesMax) * 100); ?>
    <div class="chart-row">
      <span class="chart-label"><?= e(date('d/m', strtotime($day))) ?></span>
      <span class="chart-track"><span class="chart-bar" style="width: <?= $width ?>%"></span></span>
      <strong><?= (int) $count ?></strong>
    </div>
  <?php endforeach; ?>
  <p class="muted">Les réservations en attente ou annulées ne sont pas comptées.</p>
</div>

<h2>Réservations récentes</h2>
<?php if (!$latest): ?>
  <div class="empty">Aucune réservation pour le moment.</div>
<?php else: ?>
  <div class="table-wrapper">
    <table>
      <thead><tr><th>Réservation</th><th>Contact</th><th>Trajet</th><th>Billets</th><th>Total</th><th>État</th></tr></thead>
      <tbody>
      <?php foreach ($latest as $reservation): ?>
        <tr>
          <td><a href="/reservations/<?= (int) $reservation['id'] ?>">#<?= (int) $reservation['id'] ?></a></td>
          <td><?= e($reservation['customer_name']) ?></td>
          <td><?= e($reservation['origin']) ?> → <?= e($reservation['destination']) ?><br><?= e(date('d/m/Y H:i', strtotime($reservation['departure_at']))) ?></td>
          <td><?= (int) $reservation['ticket_count'] ?></td>
          <td><?= number_format((int) $reservation['total_amount'], 0, ',', ' ') ?> Ar</td>
          <td><?= e(array('pending' => 'En attente', 'confirmed' => 'Confirmée', 'cancelled' => 'Annulée')[$reservation['status']]) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
