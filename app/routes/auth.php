<?php

function page_logout() {
    unset($_SESSION['user'], $_SESSION['uid'], $_SESSION['last']);
    flash('success', 'Vous êtes déconnecté.');
    redirect('/login');
}

function action_logout() {
    page_logout();
}

Flight::route('POST /logout', 'action_logout');