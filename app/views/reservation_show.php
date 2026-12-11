<div class="page-heading">
  <div>
    <p class="eyebrow">Réservation</p>
    <h1>#<?= (int) $reservation['id'] ?></h1>
  </div>
  <?php if ($isManager && $reservation['status'] === 'pending'): ?>
    <form method="post" action="/reservations/<?= (int) $reservation['id'] ?>/confirm">
      <?= csrf_field() ?>
      <button type="submit">Confirmer le paiement</button>
    </form>
  <?php endif; ?>
</div>

<section class="detail-card">
  <dl class="detail-list">
    <div><dt>Contact</dt><dd><?= e($reservation['customer_name']) ?> · <?= e($reservation['customer_email']) ?></dd></div>
    <?php if ($reservation['customer_phone']): ?><div><dt>Téléphone</dt><dd><?= e($reservation['customer_phone']) ?></dd></div><?php endif; ?>
    <div><dt>Créée par</dt><dd><?= e($reservation['created_by_name']) ?></dd></div>
    <div><dt>Statut</dt><dd><?= e(array('pending' => 'En attente', 'confirmed' => 'Confirmée', 'cancelled' => 'Annulée')[$reservation['status']]) ?></dd></div>
    <div><dt>Paiement</dt><dd><?= $reservation['payment_status'] === 'paid' ? 'Payé (confirmé manuellement)' : 'Non payé' ?></dd></div>
    <div><dt>Total</dt><dd><?= number_format((int) $reservation['total_amount'], 0, ',', ' ') ?> Ar</dd></div>
  </dl>
</section>

<h2>Billets voyageurs</h2>
<?php if (!$tickets): ?>
  <div class="empty">Aucun billet n'est associé à cette réservation.</div>
<?php else: ?>
  <div class="table-wrapper">
    <table>
      <thead><tr><th>Billet</th><th>Voyageur</th><th>Trajet</th><th>Départ</th><th>Tarif figé</th></tr></thead>
      <tbody>
      <?php foreach ($tickets as $ticket): ?>
        <tr>
          <td><a href="/tickets/<?= (int) $ticket['id'] ?>">#<?= (int) $ticket['id'] ?></a></td>
          <td><?= e($ticket['passenger_name']) ?></td>
          <td><?= e($ticket['origin']) ?> → <?= e($ticket['destination']) ?></td>
          <td><?= e(date('d/m/Y H:i', strtotime($ticket['departure_at']))) ?></td>
          <td><?= number_format((int) $ticket['fare_amount'], 0, ',', ' ') ?> Ar</td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php if ($reservation['status'] !== 'cancelled' && ($isManager || ($reservation['status'] === 'pending' && $reservation['payment_status'] === 'unpaid'))): ?>
  <form method="post" action="/reservations/<?= (int) $reservation['id'] ?>/cancel" class="danger-zone"
        onsubmit="return confirm('Annuler cette réservation ? Les remboursements éventuels restent manuels.');">
    <?= csrf_field() ?>
    <button class="danger" type="submit">Annuler la réservation</button>
  </form>
<?php endif; ?>

<p><a class="btn secondary" href="/reservations">Retour aux réservations</a></p>
