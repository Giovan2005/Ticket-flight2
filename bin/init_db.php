<?php
// Usage : php bin/init_db.php
$root = dirname(__DIR__);
$dataDir = $root . '/data';

if (!is_dir($dataDir)) {
    mkdir($dataDir, 0775, true);
}

$pdo = new PDO('sqlite:' . $dataDir . '/app.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');
$schema = file_get_contents($dataDir . '/schema.sql');
$pdo->exec($schema);

echo "SQLite database initialized.\n";
