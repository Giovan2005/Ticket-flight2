<?php
function db() {
    return Flight::db();
}

define('STATUSES', array(
    'open' => 'Ouvert',
    'in_progress' => 'En cours',
    'closed' => 'Ferme'
));

define('PRIORITIES', array(
    'low' => 'Basse',
    'medium' => 'Moyenne',
    'high' => 'Haute'
));

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function post($name) {
    if (isset($_POST[$name]) && is_string($_POST[$name])) {
        return trim($_POST[$name]);
    }
    return '';
}

function post_raw($name) {
    if (isset($_POST[$name]) && is_string($_POST[$name])) {
        return $_POST[$name];
    }
    return '';
}

function redirect($url) {
    header('Location: ' . $url, true, 302);
    exit;
}

function flash($type, $message) {
    if (!isset($_SESSION['flash'])) {
        $_SESSION['flash'] = array();
    }
    $_SESSION['flash'][] = array('type' => $type, 'message' => $message);
}

function take_flash() {
    $messages = isset($_SESSION['flash']) ? $_SESSION['flash'] : array();
    unset($_SESSION['flash']);
    return $messages;
}

function csrf_token() {
    if (!isset($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function valid_csrf($token) {
    return isset($_SESSION['csrf']) && is_string($token)
        && hash_equals($_SESSION['csrf'], $token);
}

function valid_password($password) {
    if (!is_string($password) || strlen($password) > 72) {
        return false;
    }

    $length = preg_match_all('/./us', $password, $matches);
    return $length !== false && $length >= 15;
}

function destroy_session() {
    $_SESSION = array();
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', array(
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => isset($params['samesite']) ? $params['samesite'] : 'Lax'
        ));
    }
    session_destroy();
}

function current_user() {
    if (!isset($_SESSION['uid'])) {
        return null;
    }

    if (isset($_SESSION['last']) && time() - (int) $_SESSION['last'] > 1800) {
        destroy_session();
        return null;
    }

    $st = db()->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
    $st->execute(array($_SESSION['uid']));
    $user = $st->fetch();

    if ($user) {
        $_SESSION['last'] = time();
    }

    return $user ? $user : null;
}

function require_login() {
    $user = current_user();
    if ($user === null) {
        flash('error', 'Connectez-vous pour continuer.');
        redirect('/login');
    }
    return $user;
}

function require_role($roles) {
    $user = require_login();
    if (!is_array($roles) || !in_array($user['role'], $roles, true)) {
        Flight::halt(403, 'Accès interdit.');
    }
    return $user;
}

function require_owner_or_role($ownerId, $roles = array('manager', 'admin')) {
    $user = require_login();
    if ((int) $user['id'] !== (int) $ownerId
        && !in_array($user['role'], $roles, true)) {
        Flight::halt(404, 'Ressource introuvable.');
    }
    return $user;
}

function audit_log($action, $entityType = null, $entityId = null, $details = null) {
    $actorId = isset($_SESSION['uid']) ? (int) $_SESSION['uid'] : null;
    if (is_array($details) || is_object($details)) {
        $details = json_encode($details, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    $st = db()->prepare(
        'INSERT INTO audit_logs (actor_user_id, action, entity_type, entity_id, details) '
        . 'VALUES (?, ?, ?, ?, ?)'
    );
    $st->execute(array($actorId, $action, $entityType, $entityId, $details));
function redirect($url) {
    Flight::redirect($url);
    exit;
}

function current_user() {
    if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
        return $_SESSION['user'];
    }
    if (!isset($_SESSION['uid'])) {
        return null;
    }

    $users = array(
        1 => array('id' => 1, 'name' => 'Admin', 'role' => 'admin'),
        2 => array('id' => 2, 'name' => 'Alice', 'role' => 'user')
    );
    $uid = (int) $_SESSION['uid'];
    return isset($users[$uid]) ? $users[$uid] : null;
}

function is_admin() {
    $user = current_user();
    return $user && $user['role'] === 'admin';
}

function can_touch($ticket) {
    if (is_admin()) {
        return true;
    }
    $user = current_user();
    return $user && isset($ticket['user_id']) && (int) $ticket['user_id'] === (int) $user['id'];
}

function find_ticket($id, $deleted = false) {
    $sql = 'SELECT t.*, u.name AS author
            FROM tickets t
            JOIN users u ON u.id = t.user_id
            WHERE t.id = ?';
    $sql .= $deleted ? ' AND t.deleted_at IS NOT NULL' : ' AND t.deleted_at IS NULL';

    $statement = db()->prepare($sql);
    $statement->execute(array((int) $id));
    $ticket = $statement->fetch();

    if (!$ticket || !can_touch($ticket)) {
        render_page('error', array(
            'title' => 'Ticket introuvable',
            'message' => "Ce ticket n'existe pas ou n'est plus accessible."
        ), 404);
        exit;
    }
    return $ticket;
}

function require_login() {
    if (current_user() === null) {
        redirect('/login');
    }
}

function require_admin() {
    $user = current_user();
    if ($user === null) {
        redirect('/login');
    }
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        echo '403 Forbidden';
        exit;
    }
}

function db() {
    return Flight::db();
}

function ticket_scope($alias) {
    $where = array($alias . '.deleted_at IS NULL');
    $args = array();

    if (!is_admin()) {
        $user = current_user();
        if ($user) {
            $where[] = $alias . '.user_id = ?';
            $args[] = $user['id'];
        }
    }
    return array('where' => $where, 'args' => $args);
}

function get_param($name, $default = '') {
    if (isset($_GET[$name]) && is_string($_GET[$name])) {
        return trim($_GET[$name]);
    }
    return $default;
}

function url_with($changes) {
    $params = array_merge($_GET, $changes);
    return '?' . http_build_query($params);
}

function sort_link($column, $label, $sort, $dir) {
    $next_dir = 'asc';
    if ($sort === $column && $dir === 'ASC') {
        $next_dir = 'desc';
    }
    $arrow = '';
    if ($sort === $column) {
        $arrow = $dir === 'ASC' ? ' ▲' : ' ▼';
    }
    $url = url_with(array('sort' => $column, 'dir' => $next_dir, 'page' => 1));
    return '<a href="' . e($url) . '">' . e($label . $arrow) . '</a>';
}

function flash($type, $message) {
    if (!isset($_SESSION['flash'])) {
        $_SESSION['flash'] = array();
    }
    $_SESSION['flash'][] = array('type' => $type, 'message' => $message);
}

function csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function form_once_field() {
    if (!isset($_SESSION['ticket_form_once'])) {
        $_SESSION['ticket_form_once'] = bin2hex(random_bytes(16));
    }
    return '<input type="hidden" name="form_once" value="' . e($_SESSION['ticket_form_once']) . '">';
}

function consume_form_once() {
    $submitted = isset($_POST['form_once']) && is_string($_POST['form_once'])
        ? $_POST['form_once']
        : '';
    $current = isset($_SESSION['ticket_form_once'])
        ? $_SESSION['ticket_form_once']
        : '';

    if ($submitted === '' || $current === '' || !hash_equals($current, $submitted)) {
        return false;
    }
    unset($_SESSION['ticket_form_once']);
    return true;
}

function post($name) {
    if (isset($_POST[$name]) && is_string($_POST[$name])) {
        return trim($_POST[$name]);
    }
    return '';
}

function validate_ticket() {
    $data = array(
        'title' => post('title'),
        'description' => post('description'),
        'priority' => post('priority'),
        'status' => post('status')
    );
    if ($data['priority'] === '') {
        $data['priority'] = 'medium';
    }
    if ($data['status'] === '') {
        $data['status'] = 'open';
    }

    $errors = array();
    if (mb_strlen($data['title']) < 3 || mb_strlen($data['title']) > 120) {
        $errors['title'] = 'Le titre doit contenir entre 3 et 120 caracteres.';
    }
    if (mb_strlen($data['description']) > 2000) {
        $errors['description'] = 'La description ne doit pas dépasser 2000 caracteres.';
    }
    if (!isset(PRIORITIES[$data['priority']])) {
        $errors['priority'] = 'Priorite invalide.';
    }
    if (!isset(STATUSES[$data['status']])) {
        $errors['status'] = 'Statut invalide.';
    }
    return array('data' => $data, 'errors' => $errors);
}

function verify_csrf() {
    $token = post('csrf_token');
    if ($token === '' || !isset($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {
        return false;
    }
    return true;
}

function audit($action, $ticket_id, $details) {
    $user = current_user();
    $statement = db()->prepare(
        'INSERT INTO audit_log(user_id, action, ticket_id, details) VALUES(?, ?, ?, ?)'
    );
    $statement->execute(array(
        $user ? $user['id'] : null,
        $action,
        (int) $ticket_id,
        $details
    ));
}

function render_page($view, $data = array(), $status = 200) {
    if ($status !== 200) {
        Flight::response()->status($status);
    }
    $data['user'] = current_user();
    $data['title'] = isset($data['title']) ? $data['title'] : '';
    $data['crumbs'] = isset($data['crumbs']) ? $data['crumbs'] : array();
    $data['content'] = Flight::view()->fetch($view, $data);
    Flight::render('layout', $data);
}
