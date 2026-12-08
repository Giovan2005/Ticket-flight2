<?php
// Usage : php bin/init_db.php
$root = dirname(__DIR__);
$dataDir = $root . '/data';

if (!is_dir($dataDir)) {
    mkdir($dataDir, 0775, true);
}

$pdo = new PDO('sqlite:' . $dataDir . '/app.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('PRAGMA foreign_keys = ON');
$schema = file_get_contents($dataDir . '/schema.sql');
if ($schema === false) {
    throw new RuntimeException('Unable to read data/schema.sql.');
}
$pdo->exec($schema);

$seedPath = $dataDir . '/seed.sql';
if (is_file($seedPath)) {
    $seed = file_get_contents($seedPath);
    if ($seed === false) {
        throw new RuntimeException('Unable to read data/seed.sql.');
    }
    $pdo->exec($seed);
}

echo "SQLite database initialized.\n";
