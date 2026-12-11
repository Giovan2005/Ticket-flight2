<h1>Archiver le passager</h1>
<div class="detail-card">
  <p>Archiver <strong><?= e($customer['name']) ?></strong> ? Les réservations et billets existants seront conservés.</p>
  <form method="post" action="/customers/<?= (int) $customer['id'] ?>/delete">
    <?= csrf_field() ?>
    <button class="danger" type="submit">Confirmer l'archivage</button>
    <a class="btn secondary" href="/customers/<?= (int) $customer['id'] ?>">Annuler</a>
  </form>
</div>
