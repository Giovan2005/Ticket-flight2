<h1><?= e($heading) ?></h1>

<?php if (!empty($errors)): ?>
  <div class="form-errors" role="alert">
    <p>Corrigez les champs signalés.</p>
    <ul><?php foreach ($errors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<form class="form-card" method="post" action="<?= e($action) ?>">
  <?= csrf_field() ?>
  <label for="origin">Ville de départ</label>
  <input id="origin" name="origin" maxlength="80" required value="<?= e($route['origin']) ?>">
  <?php if (isset($errors['origin'])): ?><small class="error"><?= e($errors['origin']) ?></small><?php endif; ?>

  <label for="destination">Ville d'arrivée</label>
  <input id="destination" name="destination" maxlength="80" required value="<?= e($route['destination']) ?>">
  <?php if (isset($errors['destination'])): ?><small class="error"><?= e($errors['destination']) ?></small><?php endif; ?>

  <label for="duration_minutes">Durée indicative en minutes (facultatif)</label>
  <input id="duration_minutes" name="duration_minutes" type="number" min="1" max="2880"
         value="<?= e($route['duration_minutes']) ?>">
  <?php if (isset($errors['duration_minutes'])): ?><small class="error"><?= e($errors['duration_minutes']) ?></small><?php endif; ?>

  <label for="active">Disponibilité</label>
  <select id="active" name="active">
    <option value="1"<?= (int) $route['active'] === 1 ? ' selected' : '' ?>>Active</option>
    <option value="0"<?= (int) $route['active'] !== 1 ? ' selected' : '' ?>>Désactivée</option>
  </select>

  <div class="form-actions">
    <button type="submit">Enregistrer</button>
    <a class="btn secondary" href="/routes">Annuler</a>
  </div>
</form>
