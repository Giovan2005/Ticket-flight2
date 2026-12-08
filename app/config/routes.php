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
require __DIR__ . '/../routes/profile.php';
require __DIR__ . '/../routes/admin.php';
require __DIR__ . '/../routes/password_reset.php';
require __DIR__ . '/../routes/trash.php';
