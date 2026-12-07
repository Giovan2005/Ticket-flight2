<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/routes/auth.php';
require __DIR__ . '/../app/routes/tickets.php';
require __DIR__ . '/../app/routes/dashboard.php';
require __DIR__ . '/../app/routes/profile.php';
require __DIR__ . '/../app/routes/trash.php';

// Chargement de la connexion de développement, uniquement si le fichier existe localement
if (file_exists(__DIR__ . '/../app/routes/dev_login.php')) {
    require __DIR__ . '/../app/routes/dev_login.php';
}

// ----- Page d'accueil : on envoie vers le bon endroit -----
function page_home() {
    $user = current_user();
    if ($user) {
        redirect($user['role'] == 'admin' ? '/dashboard' : '/tickets');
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