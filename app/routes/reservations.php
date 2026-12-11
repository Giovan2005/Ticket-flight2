<?php

function transport_get_reservation($id, $managersOnly = false) {
    $user = require_login();
    $id = filter_var($id, FILTER_VALIDATE_INT);
    if (!$id || $id < 1) {
        Flight::halt(404, 'Réservation introuvable.');
    }

    $sql = 'SELECT reservations.*, customers.name AS customer_name,
                   customers.email AS customer_email, customers.phone AS customer_phone,
                   users.name AS created_by_name
            FROM reservations
            JOIN customers ON customers.id = reservations.customer_id
            JOIN users ON users.id = reservations.created_by
            WHERE reservations.id = ?';
    $args = array($id);
    $manager = in_array($user['role'], array('manager', 'admin'), true);
    if ($managersOnly && !$manager) {
        Flight::halt(403, 'Accès interdit.');
    }
    if (!$manager) {
        $sql .= ' AND reservations.created_by = ?';
        $args[] = $user['id'];
    }

    $statement = db()->prepare($sql);
    $statement->execute($args);
    $reservation = $statement->fetch();
    if (!$reservation) {
        Flight::halt(404, 'Réservation introuvable.');
    }
    return $reservation;
}

function reservation_form_data($departure, $user, $submitted = array()) {
    return array(
        'departure' => $departure,
        'contact_name' => isset($submitted['contact_name']) ? $submitted['contact_name'] : $user['name'],
        'contact_email' => isset($submitted['contact_email']) ? $submitted['contact_email'] : $user['email'],
        'contact_phone' => isset($submitted['contact_phone']) ? $submitted['contact_phone'] : '',
        'passengers' => isset($submitted['passengers']) ? $submitted['passengers'] : $user['name'],
        'errors' => isset($submitted['errors']) ? $submitted['errors'] : array()
    );
}

function page_reservation_new($departureId) {
    $user = require_login();
    $departure = transport_get_departure($departureId);
    if ($departure['status'] !== 'scheduled' || !$departure['route_active']
        || $departure['route_deleted_at'] !== null
        || $departure['departure_at'] <= gmdate('Y-m-d H:i:s')
        || (int) $departure['available_seats'] < 1) {
        Flight::halt(409, 'Ce départ n’est plus réservable.');
    }

    render_page('reservation_form', array_merge(
        array(
            'title' => 'Réserver un billet',
            'crumbs' => array(
                array('Départs', '/departures'),
                array('Détail', '/departures/' . (int) $departure['id']),
                array('Réserver', null)
            )
        ),
        reservation_form_data($departure, $user)
    ));
}

function action_reservation_create($departureId) {
    $user = require_login();
    if (!verify_csrf()) {
        Flight::halt(403, 'Formulaire invalide. Rechargez la page.');
    }

    $departure = transport_get_departure($departureId);
    $contact = array(
        'contact_name' => post('contact_name'),
        'contact_email' => strtolower(post('contact_email')),
        'contact_phone' => post('contact_phone'),
        'passengers' => post('passengers')
    );
    $errors = array();

    if (mb_strlen($contact['contact_name']) < 2 || mb_strlen($contact['contact_name']) > 120) {
        $errors['contact_name'] = 'Le nom du contact doit contenir entre 2 et 120 caractères.';
    }
    if (!filter_var($contact['contact_email'], FILTER_VALIDATE_EMAIL)
        || strlen($contact['contact_email']) > 254) {
        $errors['contact_email'] = 'Indiquez une adresse e-mail valide.';
    }
    if (mb_strlen($contact['contact_phone']) > 30) {
        $errors['contact_phone'] = 'Le téléphone ne peut pas dépasser 30 caractères.';
    }

    $passengers = preg_split('/\R/u', $contact['passengers']);
    $passengers = array_values(array_filter(array_map('trim', $passengers), function ($name) {
        return $name !== '';
    }));
    if (count($passengers) < 1 || count($passengers) > 8) {
        $errors['passengers'] = 'Indiquez entre 1 et 8 voyageurs, un nom par ligne.';
    } else {
        foreach ($passengers as $index => $name) {
            if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
                $errors['passengers'] = 'Chaque nom de voyageur doit contenir entre 2 et 120 caractères.';
                break;
            }
            $passengers[$index] = $name;
        }
    }

    if ($departure['status'] !== 'scheduled' || !$departure['route_active']
        || $departure['route_deleted_at'] !== null
        || $departure['departure_at'] <= gmdate('Y-m-d H:i:s')) {
        $errors['form'] = 'Ce départ n’est plus disponible.';
    }

    if (count($errors) > 0) {
        render_page('reservation_form', array_merge(
            array(
                'title' => 'Réserver un billet',
                'crumbs' => array(
                    array('Départs', '/departures'),
                    array('Détail', '/departures/' . (int) $departure['id']),
                    array('Réserver', null)
                )
            ),
            reservation_form_data($departure, $user, array(
                'contact_name' => $contact['contact_name'],
                'contact_email' => $contact['contact_email'],
                'contact_phone' => $contact['contact_phone'],
                'passengers' => $contact['passengers'],
                'errors' => $errors
            ))
        ), 422);
        return;
    }

    if (!consume_form_once()) {
        Flight::halt(403, 'Ce formulaire a déjà été envoyé. Rechargez la page.');
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $reserveCapacity = $pdo->prepare(
            'UPDATE departures
             SET updated_at = CURRENT_TIMESTAMP
             WHERE id = ?
               AND status = \'scheduled\'
               AND departure_at > datetime(\'now\')
               AND EXISTS (
                   SELECT 1 FROM routes
                   WHERE routes.id = departures.route_id
                     AND routes.active = 1
                     AND routes.deleted_at IS NULL
               )
               AND capacity >= (
                   SELECT COUNT(*)
                   FROM travel_tickets
                   JOIN reservations ON reservations.id = travel_tickets.reservation_id
                   WHERE travel_tickets.departure_id = departures.id
                     AND reservations.status IN (\'pending\', \'confirmed\')
               ) + ?'
        );
        $reserveCapacity->execute(array((int) $departure['id'], count($passengers)));
        if ($reserveCapacity->rowCount() !== 1) {
            $pdo->rollBack();
            $departure = transport_get_departure($departureId);
            render_page('reservation_form', array_merge(
                array(
                    'title' => 'Réserver un billet',
                    'crumbs' => array(
                        array('Départs', '/departures'),
                        array('Détail', '/departures/' . (int) $departure['id']),
                        array('Réserver', null)
                    )
                ),
                reservation_form_data($departure, $user, array(
                    'contact_name' => $contact['contact_name'],
                    'contact_email' => $contact['contact_email'],
                    'contact_phone' => $contact['contact_phone'],
                    'passengers' => $contact['passengers'],
                    'errors' => array('form' => 'Il ne reste pas assez de places pour tous ces voyageurs.')
                ))
            ), 409);
            return;
        }

        $customer = $pdo->prepare(
            'INSERT INTO customers (name, email, phone) VALUES (?, ?, ?)'
        );
        $customer->execute(array(
            $contact['contact_name'],
            $contact['contact_email'],
            $contact['contact_phone'] === '' ? null : $contact['contact_phone']
        ));
        $customerId = (int) $pdo->lastInsertId();
        $totalAmount = (int) $departure['fare_amount'] * count($passengers);
        $insertReservation = $pdo->prepare(
            'INSERT INTO reservations (customer_id, created_by, status, payment_status, total_amount)
             VALUES (?, ?, \'pending\', \'unpaid\', ?)'
        );
        $insertReservation->execute(array($customerId, $user['id'], $totalAmount));
        $reservationId = (int) $pdo->lastInsertId();
        $insertTicket = $pdo->prepare(
            'INSERT INTO travel_tickets (reservation_id, departure_id, passenger_name, fare_amount)
             VALUES (?, ?, ?, ?)'
        );
        foreach ($passengers as $passenger) {
            $insertTicket->execute(array(
                $reservationId,
                $departure['id'],
                $passenger,
                $departure['fare_amount']
            ));
        }
        audit_log('reservation_created', 'reservation', $reservationId, array(
            'ticket_count' => count($passengers),
            'total_amount' => $totalAmount
        ));
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }

    flash('success', 'Réservation enregistrée. Le paiement sera confirmé manuellement.');
    redirect('/reservations/' . $reservationId);
}

function page_reservations_list() {
    $user = require_login();
    $manager = in_array($user['role'], array('manager', 'admin'), true);
    $q = get_param('q');
    $status = get_param('status');
    $where = array();
    $args = array();
    if (!$manager) {
        $where[] = 'reservations.created_by = ?';
        $args[] = $user['id'];
    }
    if (in_array($status, array('pending', 'confirmed', 'cancelled'), true)) {
        $where[] = 'reservations.status = ?';
        $args[] = $status;
    } else {
        $status = '';
    }
    if ($q !== '') {
        $where[] = '(customers.name LIKE ? OR routes.origin LIKE ? OR routes.destination LIKE ?)';
        $args[] = '%' . $q . '%';
        $args[] = '%' . $q . '%';
        $args[] = '%' . $q . '%';
    }
    $whereSql = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';
    $sortable = array(
        'created_at' => 'reservations.created_at',
        'departure_at' => 'departures.departure_at',
        'customer' => 'customers.name',
        'status' => 'reservations.status',
        'total_amount' => 'reservations.total_amount'
    );
    $sort = get_param('sort', 'created_at');
    if (!isset($sortable[$sort])) {
        $sort = 'created_at';
    }
    $dir = strtolower(get_param('dir', 'desc')) === 'asc' ? 'ASC' : 'DESC';

    $fromSql = 'FROM reservations
                JOIN customers ON customers.id = reservations.customer_id
                JOIN users ON users.id = reservations.created_by
                JOIN travel_tickets ON travel_tickets.reservation_id = reservations.id
                JOIN departures ON departures.id = travel_tickets.departure_id
                JOIN routes ON routes.id = departures.route_id';
    $count = db()->prepare(
        'SELECT COUNT(DISTINCT reservations.id) ' . $fromSql . ' ' . $whereSql
    );
    $count->execute($args);
    $total = (int) $count->fetchColumn();

    $perPage = 10;
    $pages = max(1, (int) ceil($total / $perPage));
    $page = filter_var(get_param('page', '1'), FILTER_VALIDATE_INT);
    $page = $page === false ? 1 : max(1, min($pages, $page));
    $offset = ($page - 1) * $perPage;
    $statement = db()->prepare(
        'SELECT reservations.*, customers.name AS customer_name,
                users.name AS created_by_name, departures.departure_at,
                routes.origin, routes.destination, COUNT(travel_tickets.id) AS ticket_count
         ' . $fromSql . ' ' . $whereSql . '
         GROUP BY reservations.id
         ORDER BY ' . $sortable[$sort] . ' ' . $dir . ', reservations.id DESC
         LIMIT ' . $perPage . ' OFFSET ' . $offset
    );
    $statement->execute($args);

    render_page('reservations_list', array(
        'title' => $manager ? 'Toutes les réservations' : 'Mes réservations',
        'reservations' => $statement->fetchAll(),
        'q' => $q,
        'status' => $status,
        'sort' => $sort,
        'dir' => $dir,
        'page' => $page,
        'pages' => $pages,
        'total' => $total,
        'crumbs' => array(array('Accueil', '/'), array('Réservations', null))
    ));
}

function page_reservation_show($id) {
    $reservation = transport_get_reservation($id);
    $statement = db()->prepare(
        'SELECT travel_tickets.*, departures.departure_at,
                routes.origin, routes.destination, routes.duration_minutes
         FROM travel_tickets
         JOIN departures ON departures.id = travel_tickets.departure_id
         JOIN routes ON routes.id = departures.route_id
         WHERE travel_tickets.reservation_id = ?
         ORDER BY travel_tickets.id'
    );
    $statement->execute(array($reservation['id']));
    render_page('reservation_show', array(
        'title' => 'Réservation #' . (int) $reservation['id'],
        'reservation' => $reservation,
        'tickets' => $statement->fetchAll(),
        'isManager' => in_array(current_user()['role'], array('manager', 'admin'), true),
        'crumbs' => array(array('Réservations', '/reservations'), array('Détail', null))
    ));
}

function action_reservation_confirm($id) {
    require_role(array('manager', 'admin'));
    if (!verify_csrf()) {
        Flight::halt(403, 'Formulaire invalide. Rechargez la page.');
    }
    $reservation = transport_get_reservation($id, true);
    if ($reservation['status'] !== 'pending') {
        flash('error', 'Seule une réservation en attente peut être confirmée.');
        redirect('/reservations/' . (int) $reservation['id']);
    }

    $statement = db()->prepare(
        'UPDATE reservations
         SET status = \'confirmed\', payment_status = \'paid\',
             confirmed_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
         WHERE id = ? AND status = \'pending\''
    );
    $statement->execute(array($reservation['id']));
    if ($statement->rowCount() !== 1) {
        flash('error', 'La réservation a changé ; rechargez la page.');
        redirect('/reservations/' . (int) $reservation['id']);
    }
    audit_log('reservation_confirmed', 'reservation', (int) $reservation['id']);
    flash('success', 'Réservation confirmée et paiement enregistré manuellement.');
    redirect('/reservations/' . (int) $reservation['id']);
}

function action_reservation_cancel($id) {
    $reservation = transport_get_reservation($id);
    $user = current_user();
    $manager = in_array($user['role'], array('manager', 'admin'), true);
    if (!$manager && ($reservation['status'] !== 'pending' || $reservation['payment_status'] !== 'unpaid')) {
        flash('error', 'Vous ne pouvez annuler que vos réservations en attente et non payées.');
        redirect('/reservations/' . (int) $reservation['id']);
    }
    if (!verify_csrf()) {
        Flight::halt(403, 'Formulaire invalide. Rechargez la page.');
    }
    if ($reservation['status'] === 'cancelled') {
        flash('error', 'Cette réservation est déjà annulée.');
        redirect('/reservations/' . (int) $reservation['id']);
    }

    $statement = db()->prepare(
        'UPDATE reservations
         SET status = \'cancelled\', updated_at = CURRENT_TIMESTAMP
         WHERE id = ? AND status IN (\'pending\', \'confirmed\')'
    );
    $statement->execute(array($reservation['id']));
    if ($statement->rowCount() !== 1) {
        flash('error', 'La réservation a changé ; rechargez la page.');
        redirect('/reservations/' . (int) $reservation['id']);
    }
    audit_log('reservation_cancelled', 'reservation', (int) $reservation['id'], array(
        'payment_status' => $reservation['payment_status']
    ));
    flash(
        'success',
        $reservation['payment_status'] === 'paid'
            ? 'Réservation annulée ; tout remboursement éventuel doit être traité manuellement.'
            : 'Réservation annulée ; la capacité est à nouveau disponible.'
    );
    redirect('/reservations/' . (int) $reservation['id']);
}

function page_travel_ticket_show($id) {
    $user = require_login();
    $id = filter_var($id, FILTER_VALIDATE_INT);
    if (!$id || $id < 1) {
        Flight::halt(404, 'Billet introuvable.');
    }
    $manager = in_array($user['role'], array('manager', 'admin'), true);
    $sql = 'SELECT travel_tickets.*, reservations.id AS reservation_id,
                   reservations.created_by, reservations.status AS reservation_status,
                   reservations.payment_status, reservations.total_amount,
                   departures.departure_at, routes.origin, routes.destination,
                   customers.name AS contact_name
            FROM travel_tickets
            JOIN reservations ON reservations.id = travel_tickets.reservation_id
            JOIN departures ON departures.id = travel_tickets.departure_id
            JOIN routes ON routes.id = departures.route_id
            JOIN customers ON customers.id = reservations.customer_id
            WHERE travel_tickets.id = ?';
    $args = array($id);
    if (!$manager) {
        $sql .= ' AND reservations.created_by = ?';
        $args[] = $user['id'];
    }
    $statement = db()->prepare($sql);
    $statement->execute($args);
    $ticket = $statement->fetch();
    if (!$ticket) {
        Flight::halt(404, 'Billet introuvable.');
    }
    render_page('ticket_receipt', array(
        'title' => 'Billet #' . (int) $ticket['id'],
        'ticket' => $ticket,
        'crumbs' => array(
            array('Réservations', '/reservations'),
            array('Réservation #' . (int) $ticket['reservation_id'], '/reservations/' . (int) $ticket['reservation_id']),
            array('Billet', null)
        )
    ));
}

Flight::route('GET /departures/@id:[0-9]+/book', 'page_reservation_new');
Flight::route('POST /departures/@id:[0-9]+/reservations', 'action_reservation_create');
Flight::route('GET /reservations', 'page_reservations_list');
Flight::route('GET /reservations/@id:[0-9]+', 'page_reservation_show');
Flight::route('POST /reservations/@id:[0-9]+/confirm', 'action_reservation_confirm');
Flight::route('POST /reservations/@id:[0-9]+/cancel', 'action_reservation_cancel');
Flight::route('GET /tickets/@id:[0-9]+', 'page_travel_ticket_show');
