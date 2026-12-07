<?php

function page_tickets_placeholder() {
    require_login();
    render_page('tickets_list', array(
        'title' => 'Tickets',
        'crumbs' => array(
            array('Accueil', '/'),
            array('Tickets', null)
        )
    ));
}

Flight::route('GET /tickets', 'page_tickets_placeholder');