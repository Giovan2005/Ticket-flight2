<?php

function customer_record($id) {
    $id = filter_var($id, FILTER_VALIDATE_INT);
    if (!$id || $id < 1) {
        Flight::halt(404, 'Passager introuvable.');
    }
    $statement = db()->prepare(
        'SELECT * FROM customers WHERE id = ? AND deleted_at IS NULL'
    );
    $statement->execute(array($id));
    $customer = $statement->fetch();
    if (!$customer) {
        Flight::halt(404, 'Passager introuvable.');
    }
    return $customer;
}

function customer_form_values() {
    return array(
        'name' => post('name'),
        'email' => strtolower(post('email')),
        'phone' => post('phone')
    );
}

function customer_form_errors($data) {
    $errors = array();
    if (mb_strlen($data['name']) < 2 || mb_strlen($data['name']) > 120) {
        $errors['name'] = 'Le nom doit contenir entre 2 et 120 caractères.';
    }
    if ($data['email'] !== ''
        && (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 254)) {
        $errors['email'] = 'Adresse e-mail invalide.';
    }
    if (mb_strlen($data['phone']) > 30) {
        $errors['phone'] = 'Le téléphone ne peut pas dépasser 30 caractères.';
    }
    return $errors;
}

function page_customers_list() {
    require_role(array('manager', 'admin'));
    $q = get_param('q');
    $where = array('deleted_at IS NULL');
    $args = array();
    if ($q !== '') {
        $where[] = '(name LIKE ? OR email LIKE ? OR phone LIKE ?)';
        $args = array('%' . $q . '%', '%' . $q . '%', '%' . $q . '%');
    }
    $whereSql = implode(' AND ', $where);
    $count = db()->prepare('SELECT COUNT(*) FROM customers WHERE ' . $whereSql);
    $count->execute($args);
    $total = (int) $count->fetchColumn();
    $perPage = 10;
    $pages = max(1, (int) ceil($total / $perPage));
    $page = filter_var(get_param('page', '1'), FILTER_VALIDATE_INT);
    $page = $page === false ? 1 : max(1, min($pages, $page));
    $offset = ($page - 1) * $perPage;
    $statement = db()->prepare(
        'SELECT id, name, email, phone, created_at
         FROM customers WHERE ' . $whereSql . '
         ORDER BY name COLLATE NOCASE, id DESC
         LIMIT ' . $perPage . ' OFFSET ' . $offset
    );
    $statement->execute($args);
    render_page('customers_list', array(
        'title' => 'Passagers',
        'customers' => $statement->fetchAll(),
        'q' => $q,
        'page' => $page,
        'pages' => $pages,
        'total' => $total,
        'crumbs' => array(array('Accueil', '/'), array('Passagers', null))
    ));
}

function page_customer_new() {
    require_role(array('manager', 'admin'));
    render_page('customer_form', array(
        'title' => 'Nouveau passager',
        'heading' => 'Ajouter un passager',
        'action' => '/customers',
        'customer' => array('name' => '', 'email' => '', 'phone' => ''),
        'errors' => array(),
        'crumbs' => array(array('Passagers', '/customers'), array('Nouveau', null))
    ));
}

function action_customer_create() {
    require_role(array('manager', 'admin'));
    if (!verify_csrf()) {
        Flight::halt(403, 'Formulaire invalide. Rechargez la page.');
    }
    $data = customer_form_values();
    $errors = customer_form_errors($data);
    if (count($errors) > 0) {
        render_page('customer_form', array(
            'title' => 'Nouveau passager',
            'heading' => 'Ajouter un passager',
            'action' => '/customers',
            'customer' => $data,
            'errors' => $errors
        ), 422);
        return;
    }

    $statement = db()->prepare(
        'INSERT INTO customers (name, email, phone) VALUES (?, ?, ?)'
    );
    $statement->execute(array(
        $data['name'],
        $data['email'] === '' ? null : $data['email'],
        $data['phone'] === '' ? null : $data['phone']
    ));
    $id = (int) db()->lastInsertId();
    audit_log('customer_created', 'customer', $id);
    flash('success', 'Passager ajouté.');
    redirect('/customers/' . $id);
}

function page_customer_show($id) {
    require_role(array('manager', 'admin'));
    $customer = customer_record($id);
    $statement = db()->prepare(
        'SELECT COUNT(*) FROM reservations WHERE customer_id = ?'
    );
    $statement->execute(array($customer['id']));
    render_page('customer_show', array(
        'title' => $customer['name'],
        'customer' => $customer,
        'reservation_count' => (int) $statement->fetchColumn(),
        'crumbs' => array(array('Passagers', '/customers'), array($customer['name'], null))
    ));
}

function page_customer_edit($id) {
    require_role(array('manager', 'admin'));
    $customer = customer_record($id);
    render_page('customer_form', array(
        'title' => 'Modifier un passager',
        'heading' => 'Modifier le passager',
        'action' => '/customers/' . (int) $customer['id'] . '/update',
        'customer' => $customer,
        'errors' => array(),
        'crumbs' => array(
            array('Passagers', '/customers'),
            array($customer['name'], '/customers/' . (int) $customer['id']),
            array('Modifier', null)
        )
    ));
}

function action_customer_update($id) {
    require_role(array('manager', 'admin'));
    $customer = customer_record($id);
    if (!verify_csrf()) {
        Flight::halt(403, 'Formulaire invalide. Rechargez la page.');
    }
    $data = customer_form_values();
    $errors = customer_form_errors($data);
    if (count($errors) > 0) {
        render_page('customer_form', array(
            'title' => 'Modifier un passager',
            'heading' => 'Modifier le passager',
            'action' => '/customers/' . (int) $customer['id'] . '/update',
            'customer' => $data,
            'errors' => $errors
        ), 422);
        return;
    }
    $statement = db()->prepare(
        'UPDATE customers
         SET name = ?, email = ?, phone = ?, updated_at = CURRENT_TIMESTAMP
         WHERE id = ? AND deleted_at IS NULL'
    );
    $statement->execute(array(
        $data['name'],
        $data['email'] === '' ? null : $data['email'],
        $data['phone'] === '' ? null : $data['phone'],
        $customer['id']
    ));
    audit_log('customer_updated', 'customer', (int) $customer['id']);
    flash('success', 'Passager mis à jour.');
    redirect('/customers/' . (int) $customer['id']);
}

function page_customer_delete($id) {
    require_role(array('manager', 'admin'));
    $customer = customer_record($id);
    render_page('customer_delete', array(
        'title' => 'Archiver un passager',
        'customer' => $customer,
        'crumbs' => array(
            array('Passagers', '/customers'),
            array($customer['name'], '/customers/' . (int) $customer['id']),
            array('Archiver', null)
        )
    ));
}

function action_customer_delete($id) {
    require_role(array('manager', 'admin'));
    $customer = customer_record($id);
    if (!verify_csrf()) {
        Flight::halt(403, 'Formulaire invalide. Rechargez la page.');
    }
    $statement = db()->prepare(
        'UPDATE customers SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
         WHERE id = ? AND deleted_at IS NULL'
    );
    $statement->execute(array($customer['id']));
    audit_log('customer_archived', 'customer', (int) $customer['id']);
    flash('success', 'Passager archivé. Les réservations existantes sont conservées.');
    redirect('/customers');
}

Flight::route('GET /customers', 'page_customers_list');
Flight::route('GET /customers/new', 'page_customer_new');
Flight::route('POST /customers', 'action_customer_create');
Flight::route('GET /customers/@id:[0-9]+', 'page_customer_show');
Flight::route('GET /customers/@id:[0-9]+/edit', 'page_customer_edit');
Flight::route('POST /customers/@id:[0-9]+/update', 'action_customer_update');
Flight::route('GET /customers/@id:[0-9]+/delete', 'page_customer_delete');
Flight::route('POST /customers/@id:[0-9]+/delete', 'action_customer_delete');
