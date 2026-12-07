<?php
// ATTENTION : fichier de DÉVELOPPEMENT. Ne jamais le committer ni le déployer.
// Permet de se connecter en un clic en tant que l'utilisateur d'id donné.
function page_dev_login($id) {
    $id = (int) $id;
    if ($id === 1) {
        $_SESSION['user'] = array('id' => 1, 'name' => 'Admin', 'role' => 'admin');
    } elseif ($id === 2) {
        $_SESSION['user'] = array('id' => 2, 'name' => 'Alice', 'role' => 'user');
    } else {
        Flight::notFound();
        return;
    }

    $_SESSION['uid'] = $id;
    $_SESSION['last'] = time();
    flash('info', 'Connexion de développement.');
    redirect($id === 1 ? '/dashboard' : '/tickets');
}

Flight::route('GET /dev-login/@id:[0-9]+', 'page_dev_login');