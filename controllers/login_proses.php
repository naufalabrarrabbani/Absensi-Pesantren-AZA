<?php
include '../include/koneksi.php';
require_once '../include/auth.php';
require_once '../include/schema.php';

$c = $GLOBALS["___mysqli_ston"];
ensure_schema($c);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php');
    exit();
}

$username = trim((string) ($_POST['username'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$key = 'admin:' . strtolower($username);

if (auth_throttled($key)) {
    header('Location: ../login.php?error=locked');
    exit();
}

$st = mysqli_prepare($c, "SELECT id, username, password, nama, level, area FROM user WHERE username = ? LIMIT 1");
mysqli_stmt_bind_param($st, 's', $username);
mysqli_stmt_execute($st);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

if ($data && $username !== '' && auth_check_password($password, $data['password'])) {
    // Upgrade password plaintext lama ke hash secara otomatis.
    if (auth_needs_upgrade($data['password'])) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $up = mysqli_prepare($c, "UPDATE user SET password = ? WHERE id = ?");
        mysqli_stmt_bind_param($up, 'si', $hash, $data['id']);
        mysqli_stmt_execute($up);
    }
    auth_clear_fail($key);
    $fails = $_SESSION['login_fail'] ?? [];
    auth_fresh_session();
    $_SESSION['login_fail'] = $fails;
    $_SESSION['username'] = $data['username'];
    $_SESSION['nama']     = $data['nama'];
    $_SESSION['level']    = $data['level'];
    $_SESSION['area']     = $data['area'];
    $_SESSION['role']     = 'admin';
    header('Location: ../app/home_modern.php');
    exit();
}

auth_fail($key);
header('Location: ../login.php?error=1');
exit();
