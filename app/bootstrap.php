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