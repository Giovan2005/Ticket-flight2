<section class="ticket-detail">
  <h1>Supprimer le ticket</h1>
  <p>Voulez-vous supprimer « <strong><?= e($ticket['title']) ?></strong> » ?</p>

  <form method="post" action="<?= e($action) ?>">
    <?= csrf_field() ?>
    <?= form_once_field() ?>
    <button type="submit" class="danger">Confirmer la suppression</button>
    <a class="btn" href="<?= e($cancel) ?>">Annuler</a>
  </form>
</section>