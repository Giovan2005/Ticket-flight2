<?php

function page_dashboard() {
    $user = require_login();
    $manager = in_array($user['role'], array('manager', 'admin'), true);
    $scope = $manager ? '' : ' WHERE created_by = ?';
    $args = $manager ? array() : array($user['id']);

    $statement = db()->prepare(
        'SELECT
            SUM(CASE WHEN status = \'pending\' THEN 1 ELSE 0 END) AS pending_count,
            SUM(CASE WHEN status = \'confirmed\' THEN 1 ELSE 0 END) AS confirmed_count,
            SUM(CASE WHEN status = \'cancelled\' THEN 1 ELSE 0 END) AS cancelled_count,
            SUM(CASE WHEN status = \'confirmed\' AND payment_status = \'paid\' THEN total_amount ELSE 0 END) AS paid_amount
         FROM reservations' . $scope
    );
    $statement->execute($args);
    $summary = $statement->fetch();

    $ticketScope = $manager ? '' : ' AND reservations.created_by = ?';
    $todayTickets = db()->prepare(
        'SELECT COUNT(*)
         FROM travel_tickets
         JOIN reservations ON reservations.id = travel_tickets.reservation_id
         JOIN departures ON departures.id = travel_tickets.departure_id
         WHERE reservations.status = \'confirmed\'
           AND date(departures.departure_at) = date(\'now\')' . $ticketScope
    );
    $todayTickets->execute($args);

    $dailySalesStatement = db()->prepare(
        'SELECT date(reservations.confirmed_at) AS confirmation_date, COUNT(travel_tickets.id) AS ticket_count
         FROM reservations
         JOIN travel_tickets ON travel_tickets.reservation_id = reservations.id
         WHERE reservations.status = \'confirmed\'
           AND reservations.confirmed_at >= datetime(\'now\', \'-6 days\')'
           . ($manager ? '' : ' AND reservations.created_by = ?') . '
         GROUP BY date(reservations.confirmed_at)
         ORDER BY confirmation_date'
    );
    $dailySalesStatement->execute($args);
    $dailySalesRows = $dailySalesStatement->fetchAll();
    $dailySales = array();
    $today = new DateTimeImmutable('today');
    for ($offset = 6; $offset >= 0; $offset--) {
        $day = $today->modify('-' . $offset . ' days')->format('Y-m-d');
        $dailySales[$day] = 0;
    }
    foreach ($dailySalesRows as $row) {
        if (array_key_exists($row['confirmation_date'], $dailySales)) {
            $dailySales[$row['confirmation_date']] = (int) $row['ticket_count'];
        }
    }
    $dailySalesMax = max(1, max($dailySales));

    $departureStats = db()->query(
        'SELECT COUNT(*) AS departure_count,
                COALESCE(SUM(departures.capacity - (
                    SELECT COUNT(*)
                    FROM travel_tickets
                    JOIN reservations ON reservations.id = travel_tickets.reservation_id
                    WHERE travel_tickets.departure_id = departures.id
                      AND reservations.status IN (\'pending\', \'confirmed\')
                )), 0) AS available_seats
         FROM departures
         JOIN routes ON routes.id = departures.route_id
         WHERE departures.status = \'scheduled\'
           AND routes.active = 1
           AND routes.deleted_at IS NULL
           AND date(departures.departure_at) = date(\'now\')'
    )->fetch();

    $latest = db()->prepare(
        'SELECT reservations.id, reservations.status, reservations.total_amount,
                reservations.created_at, customers.name AS customer_name,
                departures.departure_at, routes.origin, routes.destination,
                COUNT(travel_tickets.id) AS ticket_count
         FROM reservations
         JOIN customers ON customers.id = reservations.customer_id
         JOIN travel_tickets ON travel_tickets.reservation_id = reservations.id
         JOIN departures ON departures.id = travel_tickets.departure_id
         JOIN routes ON routes.id = departures.route_id
         WHERE 1 = 1' . ($manager ? '' : ' AND reservations.created_by = ?') . '
         GROUP BY reservations.id
         ORDER BY reservations.created_at DESC
         LIMIT 5'
    );
    $latest->execute($args);

    render_page('dashboard', array(
        'title' => 'Tableau de bord',
        'manager' => $manager,
        'stats' => array(
            'pending' => (int) $summary['pending_count'],
            'confirmed' => (int) $summary['confirmed_count'],
            'cancelled' => (int) $summary['cancelled_count'],
            'paid_amount' => (int) $summary['paid_amount'],
            'today_tickets' => (int) $todayTickets->fetchColumn(),
            'today_departures' => (int) $departureStats['departure_count'],
            'available_seats' => (int) $departureStats['available_seats']
        ),
        'dailySales' => $dailySales,
        'dailySalesMax' => $dailySalesMax,
        'latest' => $latest->fetchAll(),
        'crumbs' => array(array('Accueil', '/'), array('Tableau de bord', null))
    ));
}

Flight::route('GET /dashboard', 'page_dashboard');
