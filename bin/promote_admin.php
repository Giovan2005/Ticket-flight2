<?php
// Usage : php bin/promote_admin.php account@example.invalid
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$email = isset($argv[1]) ? strtolower(trim($argv[1])) : '';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php bin/promote_admin.php account@example.invalid\n");
    exit(1);
}

$root = dirname(__DIR__);
$pdo = new PDO('sqlite:' . $root . '/data/app.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');
$st = $pdo->prepare('SELECT id, role FROM users WHERE email = ?');
$st->execute(array($email));
$user = $st->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    fwrite(STDERR, "Create the account through /register before promoting it.\n");
    exit(1);
}

if ($user['role'] !== 'admin') {
    $st = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
    $st->execute(array('admin', $user['id']));
    $st = $pdo->prepare(
        'INSERT INTO audit_logs (actor_user_id, action, entity_type, entity_id, details) '
        . 'VALUES (NULL, ?, ?, ?, ?)'
    );
    $st->execute(array('admin_bootstrapped', 'user', $user['id'], 'Promoted from the local CLI.'));
}

echo "Administrator role ensured.\n";