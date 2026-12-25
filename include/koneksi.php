<?php
// Set timezone to Indonesia (GMT+7)
date_default_timezone_set('Asia/Jakarta');

// Default = environment LOCAL (XAMPP / php -S).
$srvr="localhost";
$db="absenaza";
$usr="root";
$pwd="";

// Production (Hostinger): buat file include/koneksi.local.php di server berisi
// $srvr, $db, $usr, $pwd yang asli. File itu TIDAK ada di git, jadi tidak
// akan tertimpa saat deploy. Lihat include/koneksi.local.php.example.
if (file_exists(__DIR__ . '/koneksi.local.php')) {
    include __DIR__ . '/koneksi.local.php';
}

($GLOBALS["___mysqli_ston"] = mysqli_connect($srvr, $usr, $pwd));
mysqli_select_db($GLOBALS["___mysqli_ston"], $db);

// Set MySQL timezone to Asia/Jakarta as well
mysqli_query($GLOBALS["___mysqli_ston"], "SET time_zone = '+07:00'");
?>
