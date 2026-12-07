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

Flight::register('db', 'PDO', array('sqlite:' . $root . '/data/app.sqlite'), function($pdo) {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
});