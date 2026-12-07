<?php
// Chargement de Flight et de la configuration du projet.
$ds = DIRECTORY_SEPARATOR;
require __DIR__ . '/../../vendor/autoload.php';

$app = Flight::app();

$config = require __DIR__ . '/config.php';

// Chargement des services puis des routes.
require __DIR__ . '/services.php';
$router = $app->router();
require __DIR__ . '/routes.php';

$app->start();
