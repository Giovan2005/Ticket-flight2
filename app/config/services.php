<?php
// Une connexion PDO SQLite shared par les routes Flight.
$app->register('db', PDO::class, array(
    'sqlite:' . dirname(__DIR__, 2) . '/data/app.sqlite'
), function ($pdo) {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
});
