<header>
  <a class="brand" href="/">Ticketo</a>
  <nav>
    <a href="/departures">Départs</a>
    <?php if ($user): ?>
      <a href="/dashboard">Tableau de bord</a>
      <a href="/reservations"><?= in_array($user['role'], array('manager', 'admin'), true) ? 'Toutes les réservations' : 'Mes réservations' ?></a>
      <?php if (in_array($user['role'], array('manager', 'admin'), true)): ?>
        <a href="/routes">Trajets</a>
        <a href="/customers">Passagers</a>
      <?php endif; ?>
      <a href="/profile">Mon profil</a>
      <span><?= e($user['name']) ?></span>
      <form method="post" action="/logout" class="inline">
        <?= csrf_field() ?>
        <button>Déconnexion</button>
      </form>
    <?php else: ?>
      <a href="/login">Connexion</a>
      <a href="/register">Inscription</a>
    <?php endif; ?>
  </nav>
</header>