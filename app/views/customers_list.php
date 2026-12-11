<div class="page-heading">
  <div>
    <h1>Passagers</h1>
    <p><?= (int) $total ?> contact<?= $total === 1 ? '' : 's' ?>.</p>
  </div>
  <a class="btn" href="/customers/new">Ajouter un passager</a>
</div>

<form method="get" action="/customers" class="filter-form">
  <label>Rechercher par nom, e-mail ou téléphone
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Saisir une recherche">
  </label>
  <button type="submit">Rechercher</button>
</form>

<?php if (!$customers): ?>
  <div class="empty">Aucun passager ne correspond à la recherche.</div>
<?php else: ?>
  <div class="table-wrapper">
    <table>
      <thead><tr><th>Nom</th><th>E-mail</th><th>Téléphone</th><th>Ajouté le</th></tr></thead>
      <tbody>
      <?php foreach ($customers as $customer): ?>
        <tr>
          <td><a href="/customers/<?= (int) $customer['id'] ?>"><?= e($customer['name']) ?></a></td>
          <td><?= e($customer['email'] ?: '—') ?></td>
          <td><?= e($customer['phone'] ?: '—') ?></td>
          <td><?= e(substr($customer['created_at'], 0, 10)) ?></td>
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
