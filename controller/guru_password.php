<?php
/** Admin mengatur / mereset password login guru. */
include '../include/koneksi.php';
require_once '../include/auth.php';
require_once '../include/schema.php';

require_admin('../');
$c = $GLOBALS["___mysqli_ston"];
ensure_schema($c);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    header('Location: ../app/guru_modern.php?pesan=pw_gagal');
    exit();
}

$id = (int) ($_POST['id'] ?? 0);
$aksi = $_POST['aksi'] ?? 'set';

if ($aksi === 'nonaktif') {
    $st = mysqli_prepare($c, "UPDATE guru SET password = NULL WHERE id = ?");
    mysqli_stmt_bind_param($st, 'i', $id);
    mysqli_stmt_execute($st);
    header('Location: ../app/guru_modern.php?pesan=pw_nonaktif');
    exit();
}

$pw = (string) ($_POST['password'] ?? '');
if (strlen($pw) < 6) {
    header('Location: ../app/guru_modern.php?pesan=pw_pendek');
    exit();
}
$hash = password_hash($pw, PASSWORD_DEFAULT);
$st = mysqli_prepare($c, "UPDATE guru SET password = ? WHERE id = ?");
mysqli_stmt_bind_param($st, 'si', $hash, $id);
mysqli_stmt_execute($st);
header('Location: ../app/guru_modern.php?pesan=' . (mysqli_stmt_affected_rows($st) >= 0 ? 'pw_ok' : 'pw_gagal'));
