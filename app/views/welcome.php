<section class="welcome">
  <h1>Bienvenue dans Ticketo</h1>
  <p>Recherchez un départ de taxi-brousse et réservez vos billets en quelques étapes.</p>
  <form method="get" action="/departures" class="filter-form welcome-search">
    <label>Ville de départ
      <input name="origin" maxlength="80" placeholder="Ex. Antananarivo">
    </label>
    <label>Ville d'arrivée
      <input name="destination" maxlength="80" placeholder="Ex. Antsirabe">
    </label>
    <label>Date
      <input type="date" name="date">
    </label>
    <button type="submit">Rechercher un départ</button>
  </form>
  <p>
    <a class="btn" href="/login">Se connecter</a>
    <a class="btn" href="/register">Créer un compte</a>
  </p>
</section>
