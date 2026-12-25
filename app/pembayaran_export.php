<?php
include '../include/koneksi.php';
session_start();
error_reporting(0);
require_once '../include/auth.php';
require_once '../include/pembayaran_lib.php';

require_admin('../');
$c = $GLOBALS["___mysqli_ston"];
ensure_schema($c);

$jenis = pb_jenis($c, (int) ($_GET['jenis'] ?? 0));
if (!$jenis) {
    exit('Jenis pembayaran tidak valid.');
}
$bulan = max(1, min(12, (int) ($_GET['bulan'] ?? date('n'))));
$tahun = (int) ($_GET['tahun'] ?? date('Y'));
$kode = (string) ($_GET['kelas'] ?? '');

$kelasList = pb_semua_kelas($c);
if ($kode !== '') {
    $kelasList = array_values(array_filter($kelasList, fn($k) => $k['kode_kelas'] === $kode));
    if (!$kelasList) {
        $kelasList = [['kode_kelas' => $kode, 'nama_kelas' => $kode, 'wali_kelas' => '']];
    }
}

$periode = $jenis['bulanan'] ? pb_bulan($bulan) . '-' . $tahun : 'Tahun-' . $tahun;
$fname = 'pembayaran_' . preg_replace('/\W+/', '_', $jenis['nama']) . '_' . $periode . ($kode !== '' ? '_' . preg_replace('/\W+/', '_', $kode) : '') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $fname . '"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
fputcsv($out, ['Kelas', 'Wali Kelas', 'NISN', 'Nama Siswa', 'Pembayaran', 'Periode', 'Tagihan', 'Dibayar', 'Kurang', 'Status', 'Status Input Terakhir', 'Metode', 'Terakhir Bayar'], ';');
foreach ($kelasList as $k) {
    foreach (pb_kelas_status($c, $k['kode_kelas'], $jenis, $bulan, $tahun) as $r) {
        $kurang = $r['status'] === 'lunas' ? 0 : max(0, (int) $jenis['nominal'] - (int) $r['dibayar']);
        fputcsv($out, [
            $k['nama_kelas'], $k['wali_kelas'], '="' . $r['nik'] . '"', $r['nama'], $jenis['nama'],
            str_replace('-', ' ', $periode), (int) $jenis['nominal'], (int) $r['dibayar'], $kurang,
            pb_status_label($r), $r['status_terakhir'] ? PB_STATUS_BAYAR[$r['status_terakhir']] : '-', $r['metode'], $r['terakhir'],
        ], ';');
    }
}
fclose($out);
