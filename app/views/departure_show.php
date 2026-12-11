<div class="page-heading">
  <div>
    <p class="eyebrow">Départ taxi-brousse</p>
    <h1><?= e($departure['origin']) ?> → <?= e($departure['destination']) ?></h1>
  </div>
  <?php if ($user && in_array($user['role'], array('manager', 'admin'), true)): ?>
    <a class="btn secondary" href="/departures/<?= (int) $departure['id'] ?>/edit">Modifier</a>
  <?php endif; ?>
</div>

<section class="detail-card">
  <dl class="detail-list">
    <div><dt>Date et heure</dt><dd><?= e(date('d/m/Y à H:i', strtotime($departure['departure_at']))) ?></dd></div>
    <div><dt>Tarif par billet</dt><dd><?= number_format((int) $departure['fare_amount'], 0, ',', ' ') ?> Ar</dd></div>
    <div><dt>Places disponibles</dt><dd><?= max(0, (int) $departure['available_seats']) ?> sur <?= (int) $departure['capacity'] ?></dd></div>
    <div><dt>Durée indicative</dt><dd><?= $departure['duration_minutes'] === null ? 'Non renseignée' : (int) $departure['duration_minutes'] . ' minutes' ?></dd></div>
  </dl>
</section>

<?php if ($departure['status'] !== 'scheduled' || !$departure['route_active'] || (int) $departure['available_seats'] < 1): ?>
  <p class="notice">Ce départ n'est pas réservable actuellement.</p>
<?php elseif (!$user): ?>
  <p><a class="btn" href="/login">Connectez-vous pour réserver</a></p>
<?php else: ?>
  <p><a class="btn" href="/departures/<?= (int) $departure['id'] ?>/book">Réserver un ou plusieurs billets</a></p>
<?php endif; ?>
