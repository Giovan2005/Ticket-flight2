<?php

$root = dirname(__DIR__);
$configuredPath = getenv('TICKETO_DB_PATH');
$databasePath = $configuredPath !== false && $configuredPath !== ''
    ? $configuredPath
    : $root . '/data/app.sqlite';

if ($databasePath[0] !== DIRECTORY_SEPARATOR) {
    $databasePath = $root . '/' . $databasePath;
}

$databaseDirectory = dirname($databasePath);
if (!is_dir($databaseDirectory) && !mkdir($databaseDirectory, 0775, true) && !is_dir($databaseDirectory)) {
    throw new RuntimeException('Unable to create the database directory.');
}

$pdo = new PDO('sqlite:' . $databasePath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('PRAGMA foreign_keys = ON');

$schemaPath = $root . '/data/schema.sql';
$schema = file_get_contents($schemaPath);
if ($schema === false) {
    throw new RuntimeException('Unable to read data/schema.sql.');
}
$pdo->exec($schema);

$usersSql = $pdo->query(
    "SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'users'"
)->fetchColumn();
if (is_string($usersSql) && strpos($usersSql, "'manager'") === false) {
    migrateUserRoles($pdo);
}
ensureReservationConfirmationColumn($pdo);

$seedPath = $root . '/data/seed.sql';
if (is_file($seedPath)) {
    $seed = file_get_contents($seedPath);
    if ($seed === false) {
        throw new RuntimeException('Unable to read data/seed.sql.');
    }
    $pdo->exec($seed);
}

$violations = $pdo->query('PRAGMA foreign_key_check')->fetchAll();
if (count($violations) > 0) {
    throw new RuntimeException('SQLite foreign-key check failed after initialization.');
}

echo "SQLite database initialized: {$databasePath}\n";

function migrateUserRoles(PDO $pdo)
{
    $columns = $pdo->query('PRAGMA table_info(users)')->fetchAll();
    $available = array();
    foreach ($columns as $column) {
        $available[$column['name']] = true;
    }

    $fields = array(
        'id' => 'NULL',
        'name' => "''",
        'email' => "''",
        'password_hash' => "''",
        'role' => "'user'",
        'lang' => "'fr'",
        'notify_email' => '1',
        'email_verified_at' => 'NULL',
        'verify_token' => 'NULL',
        'pending_email' => 'NULL',
        'created_at' => 'CURRENT_TIMESTAMP'
    );
    $select = array();
    foreach ($fields as $field => $default) {
        $select[] = isset($available[$field]) ? '"' . $field . '"' : $default;
    }
    $names = implode(', ', array_map(function ($field) {
        return '"' . $field . '"';
    }, array_keys($fields)));

    $pdo->exec('PRAGMA foreign_keys = OFF');
    try {
        $pdo->beginTransaction();
        $pdo->exec(
            "CREATE TABLE users_new (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                password_hash TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT 'user'
                    CHECK (role IN ('user', 'manager', 'admin')),
                lang TEXT NOT NULL DEFAULT 'fr',
                notify_email INTEGER NOT NULL DEFAULT 1 CHECK (notify_email IN (0, 1)),
                email_verified_at TEXT,
                verify_token TEXT,
                pending_email TEXT,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )"
        );
        $pdo->exec(
            'INSERT INTO users_new (' . $names . ') SELECT '
            . implode(', ', $select) . ' FROM users'
        );
        $pdo->exec('DROP TABLE users');
        $pdo->exec('ALTER TABLE users_new RENAME TO users');
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $pdo->exec('PRAGMA foreign_keys = ON');
        throw $error;
    }
    $pdo->exec('PRAGMA foreign_keys = ON');
}

function ensureReservationConfirmationColumn(PDO $pdo)
{
    $columns = $pdo->query('PRAGMA table_info(reservations)')->fetchAll();
    foreach ($columns as $column) {
        if ($column['name'] === 'confirmed_at') {
            return;
        }
    }
    $pdo->exec('ALTER TABLE reservations ADD COLUMN confirmed_at TEXT');
}
