<div class="page-heading">
  <h1><?= e($customer['name']) ?></h1>
  <div class="actions">
    <a class="btn secondary" href="/customers/<?= (int) $customer['id'] ?>/edit">Modifier</a>
    <a class="btn danger" href="/customers/<?= (int) $customer['id'] ?>/delete">Archiver</a>
  </div>
</div>

<section class="detail-card">
  <dl class="detail-list">
    <div><dt>E-mail</dt><dd><?= e($customer['email'] ?: 'Non renseigné') ?></dd></div>
    <div><dt>Téléphone</dt><dd><?= e($customer['phone'] ?: 'Non renseigné') ?></dd></div>
    <div><dt>Réservations liées</dt><dd><?= (int) $reservation_count ?></dd></div>
  </dl>
</section>
<p><a class="btn secondary" href="/customers">Retour aux passagers</a></p>
