<?php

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

function flash($type, $message) {
    if (!isset($_SESSION['flash'])) {
        $_SESSION['flash'] = array();
    }
    $_SESSION['flash'][] = array(
        'type' => $type,
        'message' => $message
    );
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