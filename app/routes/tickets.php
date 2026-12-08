<?php

function page_tickets_list() {
    require_login();

    $sortable = array(
        'title' => 't.title',
        'status' => 't.status',
        'priority' => "CASE t.priority WHEN 'high' THEN 3 WHEN 'medium' THEN 2 ELSE 1 END",
        'author' => 'u.name',
        'created_at' => 't.created_at'
    );

    $q = get_param('q');
    $status = get_param('status');
    $sort = get_param('sort', 'created_at');
    if (!isset($sortable[$sort])) {
        $sort = 'created_at';
    }

    $dir = strtolower(get_param('dir', 'desc')) === 'asc' ? 'ASC' : 'DESC';
    $scope = ticket_scope('t');
    $where = $scope['where'];
    $args = $scope['args'];

    if ($q !== '') {
        $where[] = '(t.title LIKE ? OR t.description LIKE ?)';
        $args[] = '%' . $q . '%';
        $args[] = '%' . $q . '%';
    }
    if (isset(STATUSES[$status])) {
        $where[] = 't.status = ?';
        $args[] = $status;
    }

    $sql_where = implode(' AND ', $where);
    $count = db()->prepare(
        'SELECT COUNT(*) FROM tickets t JOIN users u ON u.id = t.user_id WHERE ' . $sql_where
    );
    $count->execute($args);
    $total = (int) $count->fetchColumn();

    $per_page = 10;
    $pages = (int) ceil($total / $per_page);
    if ($pages < 1) {
        $pages = 1;
    }

    $page = (int) get_param('page', '1');
    if ($page < 1) {
        $page = 1;
    }
    if ($page > $pages) {
        $page = $pages;
    }
    $offset = ($page - 1) * $per_page;

    $sql = 'SELECT t.*, u.name AS author
            FROM tickets t
            JOIN users u ON u.id = t.user_id
            WHERE ' . $sql_where . '
            ORDER BY ' . $sortable[$sort] . ' ' . $dir . ', t.id DESC
            LIMIT ' . $per_page . ' OFFSET ' . $offset;
    $statement = db()->prepare($sql);
    $statement->execute($args);
    $tickets = $statement->fetchAll();

    $_SESSION['list_qs'] = isset($_SERVER['QUERY_STRING']) ? $_SERVER['QUERY_STRING'] : '';

    render_page('tickets_list', array(
        'title' => 'Tickets',
        'tickets' => $tickets,
        'q' => $q,
        'status' => $status,
        'sort' => $sort,
        'dir' => $dir,
        'page' => $page,
        'pages' => $pages,
        'total' => $total,
        'crumbs' => array(
            array('Accueil', '/'),
            array('Tickets', null)
        )
    ));
}

function page_ticket_show($id) {
    require_login();
    $ticket = find_ticket($id);

    $statement = db()->prepare(
        'SELECT a.*, u.name AS who
         FROM audit_log a
         LEFT JOIN users u ON u.id = a.user_id
         WHERE a.ticket_id = ?
         ORDER BY a.id DESC'
    );
    $statement->execute(array($ticket['id']));
    $history = $statement->fetchAll();

    $back = '/tickets';
    if (isset($_SESSION['list_qs']) && $_SESSION['list_qs'] !== '') {
        $back = '/tickets?' . $_SESSION['list_qs'];
    }

    render_page('ticket_show', array(
        'title' => $ticket['title'],
        'ticket' => $ticket,
        't' => $ticket,
        'history' => $history,
        'back' => $back,
        'crumbs' => array(
            array('Accueil', '/'),
            array('Tickets', $back),
            array('Ticket #' . $ticket['id'], null)
        )
    ));
}

function page_ticket_new() {
    require_login();
    render_page('ticket_form', array(
        'title' => 'Nouveau ticket',
        'heading' => 'Nouveau ticket',
        'action' => '/tickets',
        'cancel' => '/tickets',
        'ticket' => array(
            'title' => '',
            'description' => '',
            'priority' => 'medium',
            'status' => 'open'
        ),
        'errors' => array(),
        'crumbs' => array(
            array('Accueil', '/'),
            array('Tickets', '/tickets'),
            array('Nouveau', null)
        )
    ));
}

function action_ticket_create() {
    require_login();
    if (!verify_csrf() || !consume_form_once()) {
        render_page('error', array(
            'title' => 'Requete refusee',
            'message' => 'Le formulaire est invalide ou a deja ete envoye. Actualisez la page.'
        ), 403);
        return;
    }

    $result = validate_ticket();
    $data = $result['data'];
    $errors = $result['errors'];
    if (count($errors) > 0) {
        render_page('ticket_form', array(
            'title' => 'Nouveau ticket',
            'heading' => 'Nouveau ticket',
            'action' => '/tickets',
            'cancel' => '/tickets',
            'ticket' => $data,
            'errors' => $errors
        ), 422);
        return;
    }

    $user = current_user();
    $statement = db()->prepare(
        'INSERT INTO tickets(title, description, priority, status, user_id)
         VALUES(?, ?, ?, ?, ?)'
    );
    $statement->execute(array(
        $data['title'],
        $data['description'],
        $data['priority'],
        $data['status'],
        $user['id']
    ));
    $id = (int) db()->lastInsertId();

    audit('create', $id, $data['title']);
    flash('success', 'Ticket cree.');
    redirect('/tickets/' . $id);
}

function page_ticket_edit($id) {
    require_login();
    $ticket = find_ticket($id);

    render_page('ticket_form', array(
        'title' => 'Modifier',
        'heading' => 'Modifier le ticket #' . $ticket['id'],
        'action' => '/tickets/' . $ticket['id'],
        'cancel' => '/tickets/' . $ticket['id'],
        'ticket' => $ticket,
        'errors' => array(),
        'crumbs' => array(
            array('Accueil', '/'),
            array('Tickets', '/tickets'),
            array('Ticket #' . $ticket['id'], '/tickets/' . $ticket['id']),
            array('Modifier', null)
        )
    ));
}

function action_ticket_update($id) {
    require_login();
    $ticket = find_ticket($id);

    if (!verify_csrf() || !consume_form_once()) {
        render_page('error', array(
            'title' => 'Requete refusee',
            'message' => 'Le formulaire est invalide ou a deja ete envoye. Actualisez la page.'
        ), 403);
        return;
    }

    $result = validate_ticket();
    $data = $result['data'];
    $errors = $result['errors'];
    if (count($errors) > 0) {
        render_page('ticket_form', array(
            'title' => 'Modifier',
            'heading' => 'Modifier le ticket #' . $ticket['id'],
            'action' => '/tickets/' . $ticket['id'],
            'cancel' => '/tickets/' . $ticket['id'],
            'ticket' => $data,
            'errors' => $errors
        ), 422);
        return;
    }

    $statement = db()->prepare(
        'UPDATE tickets
         SET title = ?, description = ?, priority = ?, status = ?, updated_at = CURRENT_TIMESTAMP
         WHERE id = ?'
    );
    $statement->execute(array(
        $data['title'],
        $data['description'],
        $data['priority'],
        $data['status'],
        $ticket['id']
    ));

    $details = 'modification';
    if ($ticket['status'] !== $data['status']) {
        $details = 'statut : ' . $ticket['status'] . ' -> ' . $data['status'];
    }
    audit('update', $ticket['id'], $details);
    flash('success', 'Ticket enregistre.');
    redirect('/tickets/' . $ticket['id']);
}

Flight::route('GET /tickets', 'page_tickets_list');
Flight::route('GET /tickets/new', 'page_ticket_new');
Flight::route('POST /tickets', 'action_ticket_create');
Flight::route('GET /tickets/@id:[0-9]+', 'page_ticket_show');
Flight::route('GET /tickets/@id:[0-9]+/edit', 'page_ticket_edit');
Flight::route('POST /tickets/@id:[0-9]+', 'action_ticket_update');