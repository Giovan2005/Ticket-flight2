<?php
// Chargement de Flight et de la configuration du projet.
$ds = DIRECTORY_SEPARATOR;
require __DIR__ . '/../../vendor/autoload.php';

$app = Flight::app();
$config = require __DIR__ . '/config.php';
require __DIR__ . '/../helpers.php';

// Les formulaires utilisent une session pour CSRF et les messages temporaires.
if (session_status() !== PHP_SESSION_ACTIVE) {
    $sessionDir = __DIR__ . '/../../data/sessions';
    if (!is_dir($sessionDir)) {
        mkdir($sessionDir, 0775, true);
    }
    session_save_path($sessionDir);
    session_start();
}

require __DIR__ . '/services.php';
$router = $app->router();
require __DIR__ . '/routes.php';

$app->start();
