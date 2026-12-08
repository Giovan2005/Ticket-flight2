<?php

function page_ticket_delete($id) {
    require_login();
    $ticket = find_ticket($id);

    render_page('ticket_delete', array(
        'title' => 'Supprimer',
        'ticket' => $ticket,
        'action' => '/tickets/' . $ticket['id'] . '/delete',
        'cancel' => '/tickets/' . $ticket['id'],
        'crumbs' => array(
            array('Accueil', '/'),
            array('Tickets', '/tickets'),
            array('Ticket #' . $ticket['id'], '/tickets/' . $ticket['id']),
            array('Supprimer', null)
        )
    ));
}

function action_ticket_delete($id) {
    require_login();
    $ticket = find_ticket($id);

    if (!verify_csrf() || !consume_form_once()) {
        render_page('error', array(
            'title' => 'Requete refusee',
            'message' => 'La confirmation est invalide ou a deja ete envoyee.'
        ), 403);
        return;
    }

    $statement = db()->prepare(
        'UPDATE tickets SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = ?'
    );
    $statement->execute(array($ticket['id']));
    audit('delete', $ticket['id'], 'suppression logique');
    flash('success', 'Ticket supprime.');
    redirect('/tickets');
}

Flight::route('GET /tickets/@id:[0-9]+/delete', 'page_ticket_delete');
Flight::route('POST /tickets/@id:[0-9]+/delete', 'action_ticket_delete');