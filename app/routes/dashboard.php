<?php

function page_dashboard_placeholder() {
    require_admin();
    render_page('dashboard', array(
        'title' => 'Tableau de bord',
        'crumbs' => array(
            array('Accueil', '/'),
            array('Tableau de bord', null)
        )
    ));
}

Flight::route('GET /dashboard', 'page_dashboard_placeholder');