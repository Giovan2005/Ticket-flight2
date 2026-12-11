<h1><?= e($heading) ?></h1>

<?php if (!empty($errors)): ?>
  <div class="form-errors" role="alert">
    <p>Corrigez les champs signalés.</p>
    <ul><?php foreach ($errors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<form class="form-card" method="post" action="<?= e($action) ?>">
  <?= csrf_field() ?>
  <label for="route_id">Trajet</label>
  <select id="route_id" name="route_id" required>
    <option value="">Choisir un trajet</option>
    <?php foreach ($routes as $route): ?>
      <option value="<?= (int) $route['id'] ?>"<?= (string) $departure['route_id'] === (string) $route['id'] ? ' selected' : '' ?>>
        <?= e($route['origin']) ?> → <?= e($route['destination']) ?>
      </option>
    <?php endforeach; ?>
  </select>
  <?php if (isset($errors['route_id'])): ?><small class="error"><?= e($errors['route_id']) ?></small><?php endif; ?>

  <label for="departure_at">Date et heure</label>
  <input id="departure_at" name="departure_at" type="datetime-local" required value="<?= e($departure['departure_at']) ?>">
  <?php if (isset($errors['departure_at'])): ?><small class="error"><?= e($errors['departure_at']) ?></small><?php endif; ?>

  <label for="capacity">Capacité (nombre de passagers)</label>
  <input id="capacity" name="capacity" type="number" min="1" max="200" required value="<?= e($departure['capacity']) ?>">
  <?php if (isset($errors['capacity'])): ?><small class="error"><?= e($errors['capacity']) ?></small><?php endif; ?>

  <label for="fare_amount">Tarif par billet (Ar)</label>
  <input id="fare_amount" name="fare_amount" type="number" min="0" step="1" required value="<?= e($departure['fare_amount']) ?>">
  <?php if (isset($errors['fare_amount'])): ?><small class="error"><?= e($errors['fare_amount']) ?></small><?php endif; ?>

  <label for="status">État du départ</label>
  <select id="status" name="status">
    <?php foreach (array('scheduled' => 'Prévu', 'cancelled' => 'Annulé', 'completed' => 'Terminé') as $key => $label): ?>
      <option value="<?= e($key) ?>"<?= $departure['status'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <div class="form-actions">
    <button type="submit">Enregistrer</button>
    <a class="btn secondary" href="/departures">Annuler</a>
  </div>
</form>
