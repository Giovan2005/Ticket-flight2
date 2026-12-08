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

$dir = __DIR__ . '/../data';
$pdo = new PDO('sqlite:' . $dir . '/app.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec(file_get_contents($dir . '/schema.sql'));

$count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
if ($count === 0) {
    $insert_user = $pdo->prepare(
        "INSERT INTO users(name, email, password_hash, role, email_verified_at)
         VALUES(?, ?, ?, ?, CURRENT_TIMESTAMP)"
    );
    $insert_user->execute(array('Admin', 'admin@demo.test', password_hash('Admin123!', PASSWORD_DEFAULT), 'admin'));
    $insert_user->execute(array('Alice', 'alice@demo.test', password_hash('Alice123!', PASSWORD_DEFAULT), 'user'));

    $statuses = array('open', 'in_progress', 'closed');
    $priorities = array('low', 'medium', 'high');
    $insert_ticket = $pdo->prepare(
        "INSERT INTO tickets(title, description, status, priority, user_id, created_at)
         VALUES(?, ?, ?, ?, ?, datetime('now', ?))"
    );

    for ($i = 1; $i <= 40; $i++) {
        $owner = $i % 3 === 0 ? 1 : 2;
        $status = $statuses[array_rand($statuses)];
        $priority = $priorities[array_rand($priorities)];
        $age = '-' . random_int(0, 60) . ' days';
        $insert_ticket->execute(array(
            "Ticket de demo n°$i",
            "Description du ticket $i.",
            $status,
            $priority,
            $owner,
            $age
        ));
    }
}

echo "Base prete : data/app.sqlite\n";
