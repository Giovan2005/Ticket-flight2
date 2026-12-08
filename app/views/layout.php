<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php if (isset($title)) { echo e($title) . ' · '; } ?>Ticketo</title>
  <link rel="stylesheet" href="/style.css">
</head>
<body>
<?php if (empty($hide_nav)): ?>
  <?php require __DIR__ . '/_nav.php'; ?>
<?php endif; ?>
<main>
  <?php require __DIR__ . '/_crumbs.php'; ?>
  <?php require __DIR__ . '/_flash.php'; ?>
  <?= $content ?>
</main>
<script src="/app.js"></script>
</body>
</html>