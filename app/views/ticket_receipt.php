<article class="ticket-receipt">
  <p class="eyebrow">Ticketo · Billet de transport</p>
  <h1>Billet #<?= (int) $ticket['id'] ?></h1>
  <p class="ticket-route"><?= e($ticket['origin']) ?> → <?= e($ticket['destination']) ?></p>
  <dl class="detail-list">
    <div><dt>Voyageur</dt><dd><?= e($ticket['passenger_name']) ?></dd></div>
    <div><dt>Contact de réservation</dt><dd><?= e($ticket['contact_name']) ?></dd></div>
    <div><dt>Date et heure</dt><dd><?= e(date('d/m/Y à H:i', strtotime($ticket['departure_at']))) ?></dd></div>
    <div><dt>Tarif du billet</dt><dd><?= number_format((int) $ticket['fare_amount'], 0, ',', ' ') ?> Ar</dd></div>
    <div><dt>Réservation</dt><dd><?= e(array('pending' => 'En attente de confirmation', 'confirmed' => 'Confirmée', 'cancelled' => 'Annulée')[$ticket['reservation_status']]) ?></dd></div>
    <div><dt>Paiement</dt><dd><?= $ticket['payment_status'] === 'paid' ? 'Payé manuellement' : 'À régler' ?></dd></div>
  </dl>
  <p><a class="btn secondary" href="/reservations/<?= (int) $ticket['reservation_id'] ?>">Retour à la réservation</a></p>
</article>
