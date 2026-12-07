<header>
  <a class="brand" href="/">Ticketo</a>
  <nav>
    <?php if ($user): ?>
      <?php if ($user['role'] == 'admin'): ?>
        <a href="/dashboard">Tableau de bord</a>
        <a href="/tickets">Tous les tickets</a>
      <?php else: ?>
        <a href="/tickets">Mes tickets</a>
      <?php endif; ?>
      <span><?= e($user['name']) ?></span>
      <form method="post" action="/logout" class="inline">
        <?= csrf_field() ?>
        <button>Déconnexion</button>
      </form>
    <?php else: ?>
      <a href="/dev-login/1">Connexion admin (test)</a>
      <a href="/dev-login/2">Connexion Alice (test)</a>
    <?php endif; ?>
  </nav>
</header>