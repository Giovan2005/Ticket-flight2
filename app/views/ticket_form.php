<h1><?= e($heading) ?></h1>

<form method="post" action="<?= e($action) ?>" novalidate>
  <?= csrf_field() ?>
  <?= form_once_field() ?>

  <label for="title">Titre</label>
  <input id="title" name="title" type="text" maxlength="120" value="<?= e($ticket['title']) ?>">
  <?php if (isset($errors['title'])): ?>
    <span class="error"><?= e($errors['title']) ?></span>
  <?php endif; ?>

  <label for="description">Description</label>
  <textarea id="description" name="description" rows="5" maxlength="2000"><?= e($ticket['description']) ?></textarea>
  <?php if (isset($errors['description'])): ?>
    <span class="error"><?= e($errors['description']) ?></span>
  <?php endif; ?>

  <label for="priority">Priorite</label>
  <select id="priority" name="priority">
    <?php foreach (PRIORITIES as $code => $label): ?>
      <option value="<?= e($code) ?>" <?= $ticket['priority'] === $code ? 'selected' : '' ?>>
        <?= e($label) ?>
      </option>
    <?php endforeach; ?>
  </select>
  <?php if (isset($errors['priority'])): ?>
    <span class="error"><?= e($errors['priority']) ?></span>
  <?php endif; ?>

  <label for="status">Statut</label>
  <select id="status" name="status">
    <?php foreach (STATUSES as $code => $label): ?>
      <option value="<?= e($code) ?>" <?= $ticket['status'] === $code ? 'selected' : '' ?>>
        <?= e($label) ?>
      </option>
    <?php endforeach; ?>
  </select>
  <?php if (isset($errors['status'])): ?>
    <span class="error"><?= e($errors['status']) ?></span>
  <?php endif; ?>

  <p>
    <button type="submit">Enregistrer</button>
    <a class="btn" href="<?= e($cancel) ?>">Annuler</a>
  </p>
</form>