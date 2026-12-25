<?php
include '../include/koneksi.php';
require_once '../include/auth.php';
require_once '../include/schema.php';

$c = $GLOBALS["___mysqli_ston"];
ensure_schema($c);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login_guru.php');
    exit();
}

$nip = trim((string) ($_POST['nip'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$key = 'guru:' . $nip;

if (auth_throttled($key)) {
    header('Location: ../login_guru.php?error=locked');
    exit();
}

$st = mysqli_prepare($c, "SELECT id, nip, nama, password FROM guru WHERE nip = ? LIMIT 1");
mysqli_stmt_bind_param($st, 's', $nip);
mysqli_stmt_execute($st);
$g = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

// Guru tanpa password (belum diaktifkan admin) tidak bisa login.
if ($g && $nip !== '' && $password !== '' && auth_check_password($password, $g['password'])) {
    if (auth_needs_upgrade($g['password'])) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $up = mysqli_prepare($c, "UPDATE guru SET password = ? WHERE id = ?");
        mysqli_stmt_bind_param($up, 'si', $hash, $g['id']);
        mysqli_stmt_execute($up);
    }
    auth_clear_fail($key);
    $fails = $_SESSION['login_fail'] ?? [];
    auth_fresh_session();
    $_SESSION['login_fail'] = $fails;
    $_SESSION['role']      = 'guru';
    $_SESSION['guru_nip']  = $g['nip'];
    $_SESSION['guru_nama'] = $g['nama'];
    header('Location: ../guru/index.php');
    exit();
}

auth_fail($key);
header('Location: ../login_guru.php?error=1');
exit();
