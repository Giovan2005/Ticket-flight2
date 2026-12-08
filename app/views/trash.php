<h1>Corbeille</h1>
<?php foreach ($flashes as $flash): ?>
	<p role="status"><?= e($flash['message']) ?></p>
<?php endforeach; ?>

<?php foreach (array('customers' => 'Clients', 'categories' => 'Catégories', 'products' => 'Produits') as $type => $label): ?>
	<section>
		<h2><?= e($label) ?></h2>
		<?php if (empty($$type)): ?>
			<p>Aucun élément archivé.</p>
		<?php else: ?>
			<ul>
				<?php foreach ($$type as $item): ?>
					<li>
						<strong><?= e($item['name']) ?></strong>
						<span>Archivé le <?= e($item['deleted_at']) ?></span>
						<form method="post" action="/trash/<?= e($type) ?>/<?= e($item['id']) ?>/restore">
							<input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
							<button type="submit">Restaurer</button>
						</form>
						<?php if ($user['role'] === 'admin'): ?>
							<form method="post" action="/trash/<?= e($type) ?>/<?= e($item['id']) ?>/purge" onsubmit="return confirm('Confirmer la purge définitive de cet élément ?')">
								<input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
								<button class="danger" type="submit">Purger définitivement</button>
							</form>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>
<?php endforeach; ?>
<p><a href="/dashboard">Retour</a></p>
