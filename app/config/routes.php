<?php

use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

$router->get('/', function() use ($app) {
	$app->render('welcome');
});
require __DIR__ . '/../routes/auth.php';
