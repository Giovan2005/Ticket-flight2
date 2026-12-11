<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$root = dirname(__DIR__);
require_once __DIR__ . '/helpers.php';

require_once $root . '/vendor/autoload.php';
$app = Flight::app();
$app->set('flight.views.path', __DIR__ . '/views');
$app->set('flight.views.extension', '.php');

$configuredPath = getenv('TICKETO_DB_PATH');
$databasePath = $configuredPath !== false && $configuredPath !== ''
    ? $configuredPath
    : $root . '/data/app.sqlite';
if ($databasePath[0] !== DIRECTORY_SEPARATOR) {
    $databasePath = $root . '/' . $databasePath;
}

Flight::register('db', 'PDO', array('sqlite:' . $databasePath), function($pdo) {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
});