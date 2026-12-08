<h1>Tableau de bord</h1>

<div class="dashboard-grid">
  <article class="stat-card">
    <span>Tickets ouverts</span>
    <strong><?= (int) $stats['open'] ?></strong>
    <a href="/tickets?status=open">Voir les ouverts</a>
  </article>
  <article class="stat-card">
    <span>Tickets en cours</span>
    <strong><?= (int) $stats['in_progress'] ?></strong>
    <a href="/tickets?status=in_progress">Voir les cours</a>
  </article>
  <article class="stat-card">
    <span>Tickets fermes</span>
    <strong><?= (int) $stats['closed'] ?></strong>
    <a href="/tickets?status=closed">Voir les fermes</a>
  </article>
  <article class="stat-card">
    <span>Priorite haute active</span>
    <strong><?= (int) $stats['high'] ?></strong>
    <a href="/tickets?status=open&amp;sort=priority&amp;dir=desc">Voir les prioritaires</a>
  </article>
</div>