<?php
function archived_table($type) {
	$tables = array(
		'customers' => 'customers',
		'categories' => 'categories',
		'products' => 'products'
	);
	if (!isset($tables[$type])) {
		Flight::halt(400, 'Type de ressource invalide.');
	}
	return $tables[$type];
}

function page_trash() {
	$user = require_role(array('manager', 'admin'));
	$customers = db()->query(
		'SELECT id, name, email, deleted_at FROM customers '
		. 'WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC'
	)->fetchAll();
	$categories = db()->query(
		'SELECT id, name, deleted_at FROM categories '
		. 'WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC'
	)->fetchAll();
	$products = db()->query(
		'SELECT products.id, products.name, products.price_cents, products.deleted_at, '
		. 'categories.name AS category_name FROM products '
		. 'LEFT JOIN categories ON categories.id = products.category_id '
		. 'WHERE products.deleted_at IS NOT NULL ORDER BY products.deleted_at DESC'
	)->fetchAll();

	Flight::render('trash', array(
		'user' => $user,
		'customers' => $customers,
		'categories' => $categories,
		'products' => $products,
		'flashes' => take_flash()
	));
}

function action_archive_record($type, $id) {
	require_role(array('manager', 'admin'));
	if (!valid_csrf(post('_csrf'))) {
		Flight::halt(403, 'Formulaire expire. Rechargez la page et recommencez.');
	}
	$id = filter_var($id, FILTER_VALIDATE_INT);
	if (!$id || $id < 1) {
		Flight::halt(400, 'Identifiant invalide.');
	}

	$table = archived_table($type);
	$st = db()->prepare("UPDATE {$table} SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL");
	$st->execute(array($id));
	if ($st->rowCount() !== 1) {
		Flight::halt(404, 'Ressource introuvable.');
	}

	audit_log('record_archived', $type, $id);
	flash('success', 'Élément archivé.');
	redirect('/trash');
}

function action_restore_record($type, $id) {
	require_role(array('manager', 'admin'));
	if (!valid_csrf(post('_csrf'))) {
		Flight::halt(403, 'Formulaire expire. Rechargez la page et recommencez.');
	}
	$id = filter_var($id, FILTER_VALIDATE_INT);
	if (!$id || $id < 1) {
		Flight::halt(400, 'Identifiant invalide.');
	}

	$table = archived_table($type);
	$st = db()->prepare("UPDATE {$table} SET deleted_at = NULL WHERE id = ? AND deleted_at IS NOT NULL");
	$st->execute(array($id));
	if ($st->rowCount() !== 1) {
		Flight::halt(404, 'Ressource introuvable.');
	}

	audit_log('record_restored', $type, $id);
	flash('success', 'Élément restauré.');
	redirect('/trash');
}

function action_purge_record($type, $id) {
	require_role(array('admin'));
	if (!valid_csrf(post('_csrf'))) {
		Flight::halt(403, 'Formulaire expire. Rechargez la page et recommencez.');
	}
	$id = filter_var($id, FILTER_VALIDATE_INT);
	if (!$id || $id < 1) {
		Flight::halt(400, 'Identifiant invalide.');
	}

	$table = archived_table($type);
	$pdo = db();
	try {
		$pdo->beginTransaction();
		$st = $pdo->prepare("DELETE FROM {$table} WHERE id = ? AND deleted_at IS NOT NULL");
		$st->execute(array($id));
		if ($st->rowCount() !== 1) {
			$pdo->rollBack();
			Flight::halt(404, 'Ressource introuvable.');
		}
		audit_log('record_purged', $type, $id);
		$pdo->commit();
		flash('success', 'Élément supprimé définitivement.');
	} catch (PDOException $error) {
		if ($pdo->inTransaction()) {
			$pdo->rollBack();
		}
		flash('error', 'Cet élément est encore utilisé et ne peut pas être purgé.');
	}
	redirect('/trash');
}

Flight::route('GET /trash', 'page_trash');
Flight::route('POST /archive/customers/@id', function($id) {
	action_archive_record('customers', $id);
});
Flight::route('POST /archive/categories/@id', function($id) {
	action_archive_record('categories', $id);
});
Flight::route('POST /archive/products/@id', function($id) {
	action_archive_record('products', $id);
});
Flight::route('POST /trash/customers/@id/restore', function($id) {
	action_restore_record('customers', $id);
});
Flight::route('POST /trash/categories/@id/restore', function($id) {
	action_restore_record('categories', $id);
});
Flight::route('POST /trash/products/@id/restore', function($id) {
	action_restore_record('products', $id);
});
Flight::route('POST /trash/customers/@id/purge', function($id) {
	action_purge_record('customers', $id);
});
Flight::route('POST /trash/categories/@id/purge', function($id) {
	action_purge_record('categories', $id);
});
Flight::route('POST /trash/products/@id/purge', function($id) {
	action_purge_record('products', $id);
});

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
