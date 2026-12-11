<h1><?= e($heading) ?></h1>

<?php if (!empty($errors)): ?>
  <div class="form-errors" role="alert">
    <p>Corrigez les champs signalés.</p>
    <ul><?php foreach ($errors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<form class="form-card" method="post" action="<?= e($action) ?>">
  <?= csrf_field() ?>
  <label for="name">Nom complet</label>
  <input id="name" name="name" maxlength="120" required value="<?= e($customer['name']) ?>">
  <?php if (isset($errors['name'])): ?><small class="error"><?= e($errors['name']) ?></small><?php endif; ?>

  <label for="email">E-mail (facultatif)</label>
  <input id="email" name="email" type="email" maxlength="254" value="<?= e($customer['email']) ?>">
  <?php if (isset($errors['email'])): ?><small class="error"><?= e($errors['email']) ?></small><?php endif; ?>

  <label for="phone">Téléphone (facultatif)</label>
  <input id="phone" name="phone" type="tel" maxlength="30" value="<?= e($customer['phone']) ?>">
  <?php if (isset($errors['phone'])): ?><small class="error"><?= e($errors['phone']) ?></small><?php endif; ?>

  <div class="form-actions">
    <button type="submit">Enregistrer</button>
    <a class="btn secondary" href="/customers">Annuler</a>
  </div>
</form>
