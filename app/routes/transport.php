<?php

function transport_get_route($id) {
    $id = filter_var($id, FILTER_VALIDATE_INT);
    if (!$id || $id < 1) {
        Flight::halt(404, 'Trajet introuvable.');
    }

    $statement = db()->prepare('SELECT * FROM routes WHERE id = ? AND deleted_at IS NULL');
    $statement->execute(array($id));
    $route = $statement->fetch();
    if (!$route) {
        Flight::halt(404, 'Trajet introuvable.');
    }
    return $route;
}

function transport_get_departure($id) {
    $id = filter_var($id, FILTER_VALIDATE_INT);
    if (!$id || $id < 1) {
        Flight::halt(404, 'Départ introuvable.');
    }

    $statement = db()->prepare(
        'SELECT departures.*, routes.origin, routes.destination, routes.duration_minutes,
                routes.active AS route_active,
                routes.deleted_at AS route_deleted_at,
                departures.capacity - (
                    SELECT COUNT(*)
                    FROM travel_tickets
                    JOIN reservations ON reservations.id = travel_tickets.reservation_id
                    WHERE travel_tickets.departure_id = departures.id
                      AND reservations.status IN (\'pending\', \'confirmed\')
                ) AS available_seats
         FROM departures
         JOIN routes ON routes.id = departures.route_id
         WHERE departures.id = ?'
    );
    $statement->execute(array($id));
    $departure = $statement->fetch();
    if (!$departure) {
        Flight::halt(404, 'Départ introuvable.');
    }
    return $departure;
}

function transport_validate_route() {
    $data = array(
        'origin' => post('origin'),
        'destination' => post('destination'),
        'duration_minutes' => post('duration_minutes'),
        'active' => post('active') === '0' ? 0 : 1
    );
    $errors = array();

    foreach (array('origin', 'destination') as $field) {
        if (mb_strlen($data[$field]) < 2 || mb_strlen($data[$field]) > 80) {
            $errors[$field] = 'Indiquez un lieu entre 2 et 80 caractères.';
        }
    }
    if (mb_strtolower($data['origin']) === mb_strtolower($data['destination'])) {
        $errors['destination'] = 'L’arrivée doit être différente du départ.';
    }
    if ($data['duration_minutes'] !== '') {
        $duration = filter_var($data['duration_minutes'], FILTER_VALIDATE_INT);
        if ($duration === false || $duration < 1 || $duration > 2880) {
            $errors['duration_minutes'] = 'La durée doit être comprise entre 1 et 2880 minutes.';
        } else {
            $data['duration_minutes'] = $duration;
        }
    } else {
        $data['duration_minutes'] = null;
    }

    return array('data' => $data, 'errors' => $errors);
}

function transport_validate_departure() {
    $data = array(
        'route_id' => post('route_id'),
        'departure_at' => post('departure_at'),
        'capacity' => post('capacity'),
        'fare_amount' => post('fare_amount'),
        'status' => post('status')
    );
    if ($data['status'] === '') {
        $data['status'] = 'scheduled';
    }
    $errors = array();

    $routeId = filter_var($data['route_id'], FILTER_VALIDATE_INT);
    if ($routeId === false || $routeId < 1) {
        $errors['route_id'] = 'Choisissez un trajet.';
    } else {
        $data['route_id'] = $routeId;
        $statement = db()->prepare('SELECT id FROM routes WHERE id = ? AND active = 1 AND deleted_at IS NULL');
        $statement->execute(array($routeId));
        if (!$statement->fetch()) {
            $errors['route_id'] = 'Ce trajet n’est pas disponible.';
        }
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $data['departure_at']);
    $dateErrors = DateTimeImmutable::getLastErrors();
    if (!$date || ($dateErrors !== false && ($dateErrors['warning_count'] || $dateErrors['error_count']))
        || $date->format('Y-m-d\TH:i') !== $data['departure_at']
        || $date <= new DateTimeImmutable('now')) {
        $errors['departure_at'] = 'Choisissez une date et une heure futures valides.';
    } else {
        $data['departure_at'] = $date->format('Y-m-d H:i:s');
    }

    $capacity = filter_var($data['capacity'], FILTER_VALIDATE_INT);
    if ($capacity === false || $capacity < 1 || $capacity > 200) {
        $errors['capacity'] = 'La capacité doit être comprise entre 1 et 200 voyageurs.';
    } else {
        $data['capacity'] = $capacity;
    }

    $fare = filter_var($data['fare_amount'], FILTER_VALIDATE_INT);
    if ($fare === false || $fare < 0 || $fare > 1000000000) {
        $errors['fare_amount'] = 'Indiquez un tarif entier positif.';
    } else {
        $data['fare_amount'] = $fare;
    }

    if (!in_array($data['status'], array('scheduled', 'cancelled', 'completed'), true)) {
        $errors['status'] = 'Statut de départ invalide.';
    }

    return array('data' => $data, 'errors' => $errors);
}

function transport_is_unique_error(PDOException $error) {
    return strpos($error->getMessage(), 'UNIQUE constraint failed') !== false;
}

function page_routes_list() {
    require_role(array('manager', 'admin'));
    $routes = db()->query(
        'SELECT routes.*,
                COUNT(DISTINCT departures.id) AS departure_count
         FROM routes
         LEFT JOIN departures ON departures.route_id = routes.id
         WHERE routes.deleted_at IS NULL
         GROUP BY routes.id
         ORDER BY routes.origin COLLATE NOCASE, routes.destination COLLATE NOCASE'
    )->fetchAll();

    render_page('routes_list', array(
        'title' => 'Gestion des trajets',
        'routes' => $routes,
        'crumbs' => array(array('Accueil', '/'), array('Trajets', null))
    ));
}

function page_route_new() {
    require_role(array('manager', 'admin'));
    render_page('route_form', array(
        'title' => 'Nouveau trajet',
        'heading' => 'Ajouter un trajet',
        'action' => '/routes',
        'route' => array('origin' => '', 'destination' => '', 'duration_minutes' => '', 'active' => 1),
        'errors' => array(),
        'crumbs' => array(array('Trajets', '/routes'), array('Nouveau', null))
    ));
}

function action_route_create() {
    require_role(array('manager', 'admin'));
    if (!verify_csrf()) {
        Flight::halt(403, 'Formulaire invalide. Rechargez la page.');
    }

    $result = transport_validate_route();
    if (count($result['errors']) > 0) {
        render_page('route_form', array(
            'title' => 'Nouveau trajet',
            'heading' => 'Ajouter un trajet',
            'action' => '/routes',
            'route' => $result['data'],
            'errors' => $result['errors']
        ), 422);
        return;
    }

    try {
        $statement = db()->prepare(
            'INSERT INTO routes (origin, destination, duration_minutes, active) VALUES (?, ?, ?, ?)'
        );
        $statement->execute(array(
            $result['data']['origin'],
            $result['data']['destination'],
            $result['data']['duration_minutes'],
            $result['data']['active']
        ));
    } catch (PDOException $error) {
        if (!transport_is_unique_error($error)) {
            throw $error;
        }
        render_page('route_form', array(
            'title' => 'Nouveau trajet',
            'heading' => 'Ajouter un trajet',
            'action' => '/routes',
            'route' => $result['data'],
            'errors' => array('destination' => 'Ce trajet existe déjà.')
        ), 422);
        return;
    }

    $id = (int) db()->lastInsertId();
    audit_log('route_created', 'route', $id);
    flash('success', 'Trajet ajouté.');
    redirect('/routes');
}

function page_route_edit($id) {
    require_role(array('manager', 'admin'));
    $route = transport_get_route($id);
    render_page('route_form', array(
        'title' => 'Modifier un trajet',
        'heading' => 'Modifier le trajet',
        'action' => '/routes/' . (int) $route['id'] . '/update',
        'route' => $route,
        'errors' => array(),
        'crumbs' => array(array('Trajets', '/routes'), array('Modifier', null))
    ));
}

function action_route_update($id) {
    require_role(array('manager', 'admin'));
    $route = transport_get_route($id);
    if (!verify_csrf()) {
        Flight::halt(403, 'Formulaire invalide. Rechargez la page.');
    }

    $result = transport_validate_route();
    if (count($result['errors']) > 0) {
        render_page('route_form', array(
            'title' => 'Modifier un trajet',
            'heading' => 'Modifier le trajet',
            'action' => '/routes/' . (int) $route['id'] . '/update',
            'route' => $result['data'],
            'errors' => $result['errors']
        ), 422);
        return;
    }

    try {
        $statement = db()->prepare(
            'UPDATE routes
             SET origin = ?, destination = ?, duration_minutes = ?, active = ?,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND deleted_at IS NULL'
        );
        $statement->execute(array(
            $result['data']['origin'],
            $result['data']['destination'],
            $result['data']['duration_minutes'],
            $result['data']['active'],
            $route['id']
        ));
    } catch (PDOException $error) {
        if (!transport_is_unique_error($error)) {
            throw $error;
        }
        render_page('route_form', array(
            'title' => 'Modifier un trajet',
            'heading' => 'Modifier le trajet',
            'action' => '/routes/' . (int) $route['id'] . '/update',
            'route' => $result['data'],
            'errors' => array('destination' => 'Ce trajet existe déjà.')
        ), 422);
        return;
    }

    audit_log('route_updated', 'route', (int) $route['id']);
    flash('success', 'Trajet mis à jour.');
    redirect('/routes');
}

function page_departures_list() {
    $user = current_user();
    $isManager = $user && in_array($user['role'], array('manager', 'admin'), true);
    $q = get_param('q');
    $origin = get_param('origin');
    $destination = get_param('destination');
    $dateFilter = get_param('date');
    $status = $isManager ? get_param('status', 'scheduled') : 'scheduled';
    $sortable = array(
        'origin' => 'routes.origin',
        'destination' => 'routes.destination',
        'departure_at' => 'departures.departure_at',
        'fare_amount' => 'departures.fare_amount',
        'available_seats' => 'available_seats'
    );
    $sort = get_param('sort', 'departure_at');
    if (!isset($sortable[$sort])) {
        $sort = 'departure_at';
    }
    $dir = strtolower(get_param('dir', 'asc')) === 'desc' ? 'DESC' : 'ASC';

    $where = array('routes.deleted_at IS NULL', 'departures.departure_at >= datetime(\'now\')');
    $args = array();
    if ($isManager) {
        if (in_array($status, array('scheduled', 'cancelled', 'completed'), true)) {
            $where[] = 'departures.status = ?';
            $args[] = $status;
        }
    } else {
        $where[] = 'departures.status = ?';
        $where[] = 'routes.active = 1';
        $args[] = 'scheduled';
    }
    if ($q !== '') {
        $where[] = '(routes.origin LIKE ? OR routes.destination LIKE ?)';
        $args[] = '%' . $q . '%';
        $args[] = '%' . $q . '%';
    }
    if ($origin !== '') {
        $where[] = 'routes.origin LIKE ?';
        $args[] = '%' . $origin . '%';
    }
    if ($destination !== '') {
        $where[] = 'routes.destination LIKE ?';
        $args[] = '%' . $destination . '%';
    }
    if ($dateFilter !== '') {
        $validDate = DateTimeImmutable::createFromFormat('!Y-m-d', $dateFilter);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if ($validDate && ($dateErrors === false || (!$dateErrors['warning_count'] && !$dateErrors['error_count']))
            && $validDate->format('Y-m-d') === $dateFilter) {
            $where[] = 'date(departures.departure_at) = ?';
            $args[] = $dateFilter;
        } else {
            $dateFilter = '';
        }
    }

    $whereSql = implode(' AND ', $where);
    $count = db()->prepare(
        'SELECT COUNT(*) FROM departures
         JOIN routes ON routes.id = departures.route_id
         WHERE ' . $whereSql
    );
    $count->execute($args);
    $total = (int) $count->fetchColumn();

    $perPage = 10;
    $pages = max(1, (int) ceil($total / $perPage));
    $page = filter_var(get_param('page', '1'), FILTER_VALIDATE_INT);
    $page = $page === false ? 1 : max(1, min($pages, $page));
    $offset = ($page - 1) * $perPage;
    $availabilitySql = '(departures.capacity - (
        SELECT COUNT(*)
        FROM travel_tickets
        JOIN reservations ON reservations.id = travel_tickets.reservation_id
        WHERE travel_tickets.departure_id = departures.id
          AND reservations.status IN (\'pending\', \'confirmed\')
    ))';
    $sql = 'SELECT departures.*, routes.origin, routes.destination,
                   ' . $availabilitySql . ' AS available_seats
            FROM departures
            JOIN routes ON routes.id = departures.route_id
            WHERE ' . $whereSql . '
            ORDER BY ' . $sortable[$sort] . ' ' . $dir . ', departures.id DESC
            LIMIT ' . $perPage . ' OFFSET ' . $offset;
    $statement = db()->prepare($sql);
    $statement->execute($args);

    render_page('departures_list', array(
        'title' => 'Départs',
        'departures' => $statement->fetchAll(),
        'q' => $q,
        'origin' => $origin,
        'destination' => $destination,
        'date' => $dateFilter,
        'status' => $status,
        'isManager' => $isManager,
        'sort' => $sort,
        'dir' => $dir,
        'page' => $page,
        'pages' => $pages,
        'total' => $total,
        'crumbs' => array(array('Accueil', '/'), array('Départs', null))
    ));
}

function page_departure_show($id) {
    $departure = transport_get_departure($id);
    $user = current_user();
    if ((!$user || !in_array($user['role'], array('manager', 'admin'), true))
        && ($departure['status'] !== 'scheduled' || !$departure['route_active']
            || $departure['route_deleted_at'] !== null
            || $departure['departure_at'] < gmdate('Y-m-d H:i:s'))) {
        Flight::halt(404, 'Départ introuvable.');
    }

    render_page('departure_show', array(
        'title' => $departure['origin'] . ' – ' . $departure['destination'],
        'departure' => $departure,
        'crumbs' => array(array('Départs', '/departures'), array('Détail', null))
    ));
}

function page_departure_new() {
    require_role(array('manager', 'admin'));
    $routes = db()->query(
        'SELECT id, origin, destination FROM routes
         WHERE active = 1 AND deleted_at IS NULL ORDER BY origin, destination'
    )->fetchAll();
    render_page('departure_form', array(
        'title' => 'Nouveau départ',
        'heading' => 'Ajouter un départ',
        'action' => '/departures',
        'departure' => array(
            'route_id' => '',
            'departure_at' => '',
            'capacity' => '18',
            'fare_amount' => '',
            'status' => 'scheduled'
        ),
        'routes' => $routes,
        'errors' => array(),
        'crumbs' => array(array('Départs', '/departures'), array('Nouveau', null))
    ));
}

function action_departure_create() {
    require_role(array('manager', 'admin'));
    if (!verify_csrf()) {
        Flight::halt(403, 'Formulaire invalide. Rechargez la page.');
    }

    $result = transport_validate_departure();
    if (count($result['errors']) > 0) {
        $routes = db()->query(
            'SELECT id, origin, destination FROM routes
             WHERE active = 1 AND deleted_at IS NULL ORDER BY origin, destination'
        )->fetchAll();
        $result['data']['departure_at'] = str_replace(' ', 'T', substr($result['data']['departure_at'], 0, 16));
        render_page('departure_form', array(
            'title' => 'Nouveau départ',
            'heading' => 'Ajouter un départ',
            'action' => '/departures',
            'departure' => $result['data'],
            'routes' => $routes,
            'errors' => $result['errors']
        ), 422);
        return;
    }

    try {
        $statement = db()->prepare(
            'INSERT INTO departures (route_id, departure_at, capacity, fare_amount, status, created_by)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $user = current_user();
        $statement->execute(array(
            $result['data']['route_id'],
            $result['data']['departure_at'],
            $result['data']['capacity'],
            $result['data']['fare_amount'],
            $result['data']['status'],
            $user['id']
        ));
    } catch (PDOException $error) {
        if (!transport_is_unique_error($error)) {
            throw $error;
        }
        flash('error', 'Un départ existe déjà pour ce trajet et cette heure.');
        redirect('/departures/new');
    }

    $id = (int) db()->lastInsertId();
    audit_log('departure_created', 'departure', $id);
    flash('success', 'Départ ajouté.');
    redirect('/departures/' . $id);
}

function page_departure_edit($id) {
    require_role(array('manager', 'admin'));
    $departure = transport_get_departure($id);
    $routes = db()->query(
        'SELECT id, origin, destination FROM routes
         WHERE active = 1 AND deleted_at IS NULL ORDER BY origin, destination'
    )->fetchAll();
    $departure['departure_at'] = date('Y-m-d\TH:i', strtotime($departure['departure_at']));
    render_page('departure_form', array(
        'title' => 'Modifier un départ',
        'heading' => 'Modifier le départ',
        'action' => '/departures/' . (int) $departure['id'] . '/update',
        'departure' => $departure,
        'routes' => $routes,
        'errors' => array(),
        'crumbs' => array(array('Départs', '/departures'), array('Modifier', null))
    ));
}

function action_departure_update($id) {
    require_role(array('manager', 'admin'));
    $departure = transport_get_departure($id);
    if (!verify_csrf()) {
        Flight::halt(403, 'Formulaire invalide. Rechargez la page.');
    }

    $result = transport_validate_departure();
    $countStatement = db()->prepare(
        'SELECT COUNT(*) FROM travel_tickets
         JOIN reservations ON reservations.id = travel_tickets.reservation_id
         WHERE travel_tickets.departure_id = ? AND reservations.status IN (\'pending\', \'confirmed\')'
    );
    $countStatement->execute(array($departure['id']));
    $activeTickets = (int) $countStatement->fetchColumn();

    if ($result['data']['capacity'] !== '' && $result['data']['capacity'] < $activeTickets) {
        $result['errors']['capacity'] = 'La capacité ne peut pas être inférieure aux billets actifs.';
    }
    if ($activeTickets > 0
        && ((int) $result['data']['route_id'] !== (int) $departure['route_id']
            || $result['data']['departure_at'] !== $departure['departure_at'])) {
        $result['errors']['departure_at'] = 'Le trajet ou l’heure ne peut pas changer après une réservation.';
    }

    if (count($result['errors']) > 0) {
        $routes = db()->query(
            'SELECT id, origin, destination FROM routes
             WHERE active = 1 AND deleted_at IS NULL ORDER BY origin, destination'
        )->fetchAll();
        if (isset($result['data']['departure_at']) && strpos($result['data']['departure_at'], ' ') !== false) {
            $result['data']['departure_at'] = str_replace(' ', 'T', substr($result['data']['departure_at'], 0, 16));
        }
        render_page('departure_form', array(
            'title' => 'Modifier un départ',
            'heading' => 'Modifier le départ',
            'action' => '/departures/' . (int) $departure['id'] . '/update',
            'departure' => $result['data'],
            'routes' => $routes,
            'errors' => $result['errors']
        ), 422);
        return;
    }

    try {
        $statement = db()->prepare(
            'UPDATE departures
             SET route_id = ?, departure_at = ?, capacity = ?, fare_amount = ?, status = ?,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = ?'
        );
        $statement->execute(array(
            $result['data']['route_id'],
            $result['data']['departure_at'],
            $result['data']['capacity'],
            $result['data']['fare_amount'],
            $result['data']['status'],
            $departure['id']
        ));
    } catch (PDOException $error) {
        if (!transport_is_unique_error($error)) {
            throw $error;
        }
        flash('error', 'Un départ existe déjà pour ce trajet et cette heure.');
        redirect('/departures/' . (int) $departure['id'] . '/edit');
    }

    audit_log('departure_updated', 'departure', (int) $departure['id']);
    flash('success', 'Départ mis à jour.');
    redirect('/departures/' . (int) $departure['id']);
}

Flight::route('GET /routes', 'page_routes_list');
Flight::route('GET /routes/new', 'page_route_new');
Flight::route('POST /routes', 'action_route_create');
Flight::route('GET /routes/@id:[0-9]+/edit', 'page_route_edit');
Flight::route('POST /routes/@id:[0-9]+/update', 'action_route_update');
Flight::route('GET /departures', 'page_departures_list');
Flight::route('GET /departures/new', 'page_departure_new');
Flight::route('POST /departures', 'action_departure_create');
Flight::route('GET /departures/@id:[0-9]+/edit', 'page_departure_edit');
Flight::route('POST /departures/@id:[0-9]+/update', 'action_departure_update');
Flight::route('GET /departures/@id:[0-9]+', 'page_departure_show');
