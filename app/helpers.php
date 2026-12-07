<?php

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
