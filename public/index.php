<?php
// Point d?entree unique de l?application.
if (PHP_SAPI === 'cli-server' && isset($_SERVER['REQUEST_URI'])) {
    $requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $publicRoot = realpath(__DIR__);
    $requestedFile = is_string($requestPath) ? realpath(__DIR__ . $requestPath) : false;
    $staticExtensions = array('css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'ico');
    if ($publicRoot !== false && $requestedFile !== false
        && strpos($requestedFile, $publicRoot . DIRECTORY_SEPARATOR) === 0
        && is_file($requestedFile)
        && in_array(strtolower(pathinfo($requestedFile, PATHINFO_EXTENSION)), $staticExtensions, true)) {
        return false;
    }
}

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/routes/auth.php';
require __DIR__ . '/../app/routes/transport.php';
require __DIR__ . '/../app/routes/customers.php';
require __DIR__ . '/../app/routes/reservations.php';
require __DIR__ . '/../app/routes/dashboard.php';
require __DIR__ . '/../app/routes/profile.php';
require __DIR__ . '/../app/routes/admin.php';
require __DIR__ . '/../app/routes/password_reset.php';

// ----- Page d'accueil : on envoie vers le bon endroit -----
function page_home() {
    $user = current_user();
    if ($user) {
        redirect('/departures');
    }
    render_page('welcome', array(
        'title' => 'Accueil',
        'crumbs' => array(
            array('Accueil', null)
        )
    ));
}

// ----- Page 404 propre -----
function page_404() {
    render_page('error', array(
        'title'   => 'Page introuvable',
        'message' => "Cette adresse n'existe pas ou plus."
    ), 404);
}

// ----- Erreur technique : détail dans le journal, pas à l'écran -----
function page_500($e) {
    error_log($e->getMessage());
    render_page('error', array(
        'title'   => 'Oups, un problème est survenu',
        'message' => "Une erreur inattendue s'est produite. Réessayez dans un instant."
    ), 500);
}

Flight::route('GET /', 'page_home');
Flight::map('notFound', 'page_404');
Flight::map('error', 'page_500');

Flight::start();
