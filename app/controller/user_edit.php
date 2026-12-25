<?php
include __DIR__ . '/../../include/koneksi.php';
require_once __DIR__ . '/../../include/auth.php';
require_once __DIR__ . '/../../include/schema.php';

require_admin('../../');
$c = $GLOBALS["___mysqli_ston"];
ensure_schema($c);

$id_user = (int) ($_POST['id_user'] ?? 0);
$password = (string) ($_POST['password'] ?? '');

// Hanya boleh mengganti password sendiri, kecuali superadmin.
$st = mysqli_prepare($c, "SELECT id, username FROM user WHERE id = ?");
mysqli_stmt_bind_param($st, 'i', $id_user);
mysqli_stmt_execute($st);
$target = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

if (!$target || ($target['username'] !== $_SESSION['username'] && $_SESSION['level'] !== 'superadmin')) {
    http_response_code(403);
    exit('Tidak diizinkan.');
}
if (strlen($password) < 6) {
    exit('Password minimal 6 karakter. <a href="javascript:history.back()">Kembali</a>');
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$up = mysqli_prepare($c, "UPDATE user SET password = ? WHERE id = ?");
mysqli_stmt_bind_param($up, 'si', $hash, $id_user);
if (mysqli_stmt_execute($up)) {
    header('location:../setting?sukses=' . base64_encode('password telah diganti, Terimakasih'));
} else {
    echo "Data belum dapat di simpan!!";
}
