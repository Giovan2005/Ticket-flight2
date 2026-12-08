<?php
function page_admin_users() {
    $currentUser = require_role(array('admin'));
    $users = db()->query(
        'SELECT id, name, email, role, created_at FROM users ORDER BY id'
    )->fetchAll();
    Flight::render('admin_users', array(
        'currentUser' => $currentUser,
        'users' => $users,
        'flashes' => take_flash()
    ));
}

function action_admin_user_role($id) {
    $currentUser = require_role(array('admin'));
    if (!valid_csrf(post('_csrf'))) {
        Flight::halt(403, 'Formulaire expire. Rechargez la page et recommencez.');
    }

    $targetId = filter_var($id, FILTER_VALIDATE_INT);
    $role = post('role');
    $allowedRoles = array('user', 'manager', 'admin');
    if (!$targetId || !in_array($role, $allowedRoles, true)) {
        Flight::halt(400, 'Demande invalide.');
    }
    if ((int) $currentUser['id'] === $targetId) {
        flash('error', 'Vous ne pouvez pas modifier votre propre rôle.');
        redirect('/admin/users');
    }

    $st = db()->prepare('SELECT id, role FROM users WHERE id = ?');
    $st->execute(array($targetId));
    $target = $st->fetch();
    if (!$target) {
        Flight::halt(404, 'Compte introuvable.');
    }

    if ($target['role'] === 'admin' && $role !== 'admin') {
        $adminCount = (int) db()->query(
            "SELECT COUNT(*) FROM users WHERE role = 'admin'"
        )->fetchColumn();
        if ($adminCount <= 1) {
            flash('error', 'Le dernier administrateur ne peut pas être rétrogradé.');
            redirect('/admin/users');
        }
    }

    $st = db()->prepare('UPDATE users SET role = ? WHERE id = ?');
    $st->execute(array($role, $targetId));
    audit_log('user_role_changed', 'user', $targetId, array(
        'previous_role' => $target['role'],
        'new_role' => $role
    ));
    flash('success', 'Rôle mis à jour.');
    redirect('/admin/users');
}

function page_admin_audit() {
    require_role(array('admin'));
    $logs = db()->query(
        'SELECT audit_logs.id, audit_logs.action, audit_logs.entity_type, '
        . 'audit_logs.entity_id, audit_logs.details, audit_logs.created_at, '
        . 'users.name AS actor_name '
        . 'FROM audit_logs LEFT JOIN users ON users.id = audit_logs.actor_user_id '
        . 'ORDER BY audit_logs.id DESC LIMIT 100'
    )->fetchAll();
    Flight::render('admin_audit', array('logs' => $logs));
}

Flight::route('GET /admin/users', 'page_admin_users');
Flight::route('POST /admin/users/@id/role', 'action_admin_user_role');
Flight::route('GET /admin/audit', 'page_admin_audit');