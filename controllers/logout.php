<?php
require_once '../include/auth.php';
$keGuru = auth_is_guru() && !auth_is_admin();
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
header('location:../' . ($keGuru ? 'login_guru.php' : 'login.php'));
