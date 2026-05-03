<?php
function eco_session_name($portal) {
    if ($portal === 'admin') {
        return 'ECO_ADMIN_SESSION';
    }

    if ($portal === 'owner') {
        return 'ECO_OWNER_SESSION';
    }

    return 'ECO_USER_SESSION';
}

function eco_session_path() {
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    if ($scriptDir === '/' || $scriptDir === '.') {
        return '/';
    }

    return rtrim($scriptDir, '/') . '/';
}

function eco_start_session($portal) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_name(eco_session_name($portal));
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => eco_session_path(),
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

function eco_close_session() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
}

function eco_redirect_if_logged_in() {
    if (!empty($_COOKIE[eco_session_name('admin')])) {
        eco_start_session('admin');
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
            header("Location: admin.php");
            exit();
        }
        eco_close_session();
    }

    if (!empty($_COOKIE[eco_session_name('owner')])) {
        eco_start_session('owner');
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'owner') {
            header("Location: owner.php");
            exit();
        }
        eco_close_session();
    }

    if (!empty($_COOKIE[eco_session_name('user')])) {
        eco_start_session('user');
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'user') {
            header("Location: user.php");
            exit();
        }
        eco_close_session();
    }
}

function eco_logout_session($portal) {
    eco_start_session($portal);
    session_unset();
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
