<?php

function page_dashboard() {
    require_login();

    $scope = ticket_scope('t');
    $where = implode(' AND ', $scope['where']);
    $statement = db()->prepare(
        "SELECT
            SUM(CASE WHEN t.status = 'open' THEN 1 ELSE 0 END) AS open_count,
            SUM(CASE WHEN t.status = 'in_progress' THEN 1 ELSE 0 END) AS progress_count,
            SUM(CASE WHEN t.status = 'closed' THEN 1 ELSE 0 END) AS closed_count,
            SUM(CASE WHEN t.priority = 'high' AND t.status != 'closed' THEN 1 ELSE 0 END) AS high_count
         FROM tickets t
         WHERE " . $where
    );
    $statement->execute($scope['args']);
    $stats = $statement->fetch();

    render_page('dashboard', array(
        'title' => 'Tableau de bord',
        'stats' => array(
            'open' => (int) $stats['open_count'],
            'in_progress' => (int) $stats['progress_count'],
            'closed' => (int) $stats['closed_count'],
            'high' => (int) $stats['high_count']
        ),
        'crumbs' => array(
            array('Accueil', '/'),
            array('Tableau de bord', null)
        )
    ));
}

Flight::route('GET /dashboard', 'page_dashboard');