<h1>Réserver un départ</h1>

<section class="summary-card">
  <h2><?= e($departure['origin']) ?> → <?= e($departure['destination']) ?></h2>
  <p><?= e(date('d/m/Y à H:i', strtotime($departure['departure_at']))) ?></p>
  <p><?= number_format((int) $departure['fare_amount'], 0, ',', ' ') ?> Ar par voyageur ·
     <?= max(0, (int) $departure['available_seats']) ?> place(s) restante(s)</p>
</section>

<?php if (!empty($errors['form'])): ?><p class="form-errors" role="alert"><?= e($errors['form']) ?></p><?php endif; ?>

<form class="form-card" method="post" action="/departures/<?= (int) $departure['id'] ?>/reservations">
  <?= csrf_field() ?>
  <?= form_once_field() ?>

  <h2>Contact de réservation</h2>
  <label for="contact_name">Nom du contact</label>
  <input id="contact_name" name="contact_name" maxlength="120" required value="<?= e($contact_name) ?>">
  <?php if (isset($errors['contact_name'])): ?><small class="error"><?= e($errors['contact_name']) ?></small><?php endif; ?>

  <label for="contact_email">Adresse e-mail</label>
  <input id="contact_email" name="contact_email" type="email" maxlength="254" required value="<?= e($contact_email) ?>">
  <?php if (isset($errors['contact_email'])): ?><small class="error"><?= e($errors['contact_email']) ?></small><?php endif; ?>

  <label for="contact_phone">Téléphone (facultatif)</label>
  <input id="contact_phone" name="contact_phone" type="tel" maxlength="30" value="<?= e($contact_phone) ?>">
  <?php if (isset($errors['contact_phone'])): ?><small class="error"><?= e($errors['contact_phone']) ?></small><?php endif; ?>

  <h2>Voyageurs</h2>
  <label for="passengers">Un nom complet par ligne (maximum 8 voyageurs)</label>
  <textarea id="passengers" name="passengers" rows="5" required><?= e($passengers) ?></textarea>
  <?php if (isset($errors['passengers'])): ?><small class="error"><?= e($errors['passengers']) ?></small><?php endif; ?>

  <p>La réservation sera en attente et non payée. Un gestionnaire confirmera manuellement le paiement.</p>
  <div class="form-actions">
    <button type="submit">Enregistrer la réservation</button>
    <a class="btn secondary" href="/departures/<?= (int) $departure['id'] ?>">Retour au départ</a>
  </div>
</form>
