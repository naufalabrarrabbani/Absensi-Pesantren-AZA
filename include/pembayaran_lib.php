<?php
/**
 * Logika bersama modul Pembayaran Siswa (dipakai dashboard guru & admin).
 * Siswa = tabel `karyawan`, kelasnya = karyawan.job_title (= kelas.kode_kelas).
 */

require_once __DIR__ . '/schema.php';

/** Judul modul keuangan (terpisah dari nama aplikasi absensi). */
const PB_JUDUL = 'Sistem Keuangan Siswa';

const PB_METODE = ['Transfer Rekening Yayasan', 'DANA', 'Tunai', 'Lainnya'];

function pb_bulan($n = null)
{
    $b = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
        'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return $n === null ? $b : ($b[(int) $n] ?? '-');
}

function pb_rp($n)
{
    return 'Rp ' . number_format((int) $n, 0, ',', '.');
}

function pb_q($c, $sql, $types = '', ...$params)
{
    $st = mysqli_prepare($c, $sql);
    if (!$st) {
        return false;
    }
    if ($types !== '') {
        mysqli_stmt_bind_param($st, $types, ...$params);
    }
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    if ($res === false) {
        return mysqli_stmt_affected_rows($st) >= 0;
    }
    return mysqli_fetch_all($res, MYSQLI_ASSOC);
}

function pb_jenis_list($c, $aktifOnly = true)
{
    return pb_q($c, "SELECT * FROM jenis_pembayaran " . ($aktifOnly ? "WHERE aktif=1 " : "") . "ORDER BY urutan, id") ?: [];
}

function pb_jenis($c, $id)
{
    $r = pb_q($c, "SELECT * FROM jenis_pembayaran WHERE id=?", 'i', (int) $id);
    return $r ? $r[0] : null;
}

/** Kelas yang diwalikan seorang guru. */
function pb_guru_kelas($c, $nip)
{
    return pb_q($c, "SELECT * FROM kelas WHERE wali_nip=? AND status='aktif' ORDER BY tingkat, kode_kelas", 's', $nip) ?: [];
}

function pb_semua_kelas($c)
{
    return pb_q($c, "SELECT * FROM kelas WHERE status='aktif' ORDER BY tingkat, kode_kelas") ?: [];
}

function pb_status($dibayar, $target)
{
    if ($dibayar <= 0) {
        return 'belum';
    }
    return ($target <= 0 || $dibayar >= $target) ? 'lunas' : 'sebagian';
}

/**
 * Status bayar tiap siswa di satu kelas untuk jenis + periode.
 * Jenis bulanan dicek per bulan; jenis non-bulanan dicek per tahun.
 */
function pb_kelas_status($c, $kode_kelas, $jenis, $bulan, $tahun)
{
    $bulanan = (int) $jenis['bulanan'];
    $rows = pb_q($c, "SELECT k.nik, k.nama,
                COALESCE(SUM(p.nominal),0) AS dibayar,
                COUNT(p.id) AS jml,
                MAX(p.created_at) AS terakhir,
                GROUP_CONCAT(DISTINCT p.metode SEPARATOR ', ') AS metode
            FROM karyawan k
            LEFT JOIN pembayaran p ON p.nik = k.nik AND p.jenis_id = ? AND p.tahun = ?
                 AND (? = 0 OR p.bulan = ?)
            WHERE k.job_title = ?
            GROUP BY k.nik, k.nama
            ORDER BY k.nama",
        'iiiis', (int) $jenis['id'], (int) $tahun, $bulanan, (int) $bulan, $kode_kelas) ?: [];
    foreach ($rows as &$r) {
        $r['status'] = pb_status((int) $r['dibayar'], (int) $jenis['nominal']);
    }
    return $rows;
}

function pb_ringkas($rows)
{
    $s = ['siswa' => count($rows), 'lunas' => 0, 'sebagian' => 0, 'belum' => 0, 'total' => 0];
    foreach ($rows as $r) {
        $s[$r['status']]++;
        $s['total'] += (int) $r['dibayar'];
    }
    return $s;
}

/** Riwayat transaksi, opsional dibatasi kelas & periode. */
function pb_riwayat($c, $kelasList, $jenis_id = 0, $bulan = 0, $tahun = 0, $limit = 200)
{
    if (!$kelasList) {
        return [];
    }
    $in = implode(',', array_fill(0, count($kelasList), '?'));
    $sql = "SELECT p.*, j.nama AS jenis, k.nama AS siswa
            FROM pembayaran p
            JOIN jenis_pembayaran j ON j.id = p.jenis_id
            LEFT JOIN karyawan k ON k.nik = p.nik
            WHERE p.kode_kelas IN ($in)";
    $types = str_repeat('s', count($kelasList));
    $params = $kelasList;
    if ($jenis_id) {
        $sql .= " AND p.jenis_id = ?";
        $types .= 'i';
        $params[] = (int) $jenis_id;
    }
    if ($tahun) {
        $sql .= " AND p.tahun = ?";
        $types .= 'i';
        $params[] = (int) $tahun;
    }
    if ($bulan) {
        $sql .= " AND p.bulan = ?";
        $types .= 'i';
        $params[] = (int) $bulan;
    }
    $sql .= " ORDER BY p.created_at DESC, p.id DESC LIMIT " . (int) $limit;
    return pb_q($c, $sql, $types, ...$params) ?: [];
}

/**
 * Simpan pembayaran. $kelasBoleh = daftar kode kelas yang boleh diinput
 * oleh user ini (guru: kelas walinya; admin: semua). Return [ok, pesan].
 */
function pb_simpan($c, $post, $kelasBoleh, $role, $by, $nama)
{
    $nik = trim($post['nik'] ?? '');
    $jenis = pb_jenis($c, (int) ($post['jenis_id'] ?? 0));
    $bulan = (int) ($post['bulan'] ?? 0);
    $tahun = (int) ($post['tahun'] ?? 0);
    $metode = trim($post['metode'] ?? '');
    $nominal = (int) preg_replace('/\D/', '', (string) ($post['nominal'] ?? ''));
    $ket = mb_substr(trim($post['keterangan'] ?? ''), 0, 255);

    $s = pb_q($c, "SELECT nik, nama, job_title FROM karyawan WHERE nik=?", 's', $nik);
    if (!$s) {
        return [false, 'Siswa tidak ditemukan.'];
    }
    $kelas = $s[0]['job_title'];
    if (!in_array($kelas, $kelasBoleh, true)) {
        return [false, 'Anda tidak berhak menginput pembayaran untuk siswa ini.'];
    }
    if (!$jenis || !$jenis['aktif']) {
        return [false, 'Jenis pembayaran tidak valid.'];
    }
    if ($bulan < 1 || $bulan > 12 || $tahun < 2020 || $tahun > 2100) {
        return [false, 'Bulan/tahun tidak valid.'];
    }
    if (!in_array($metode, PB_METODE, true)) {
        return [false, 'Metode pembayaran tidak valid.'];
    }
    if ($nominal <= 0) {
        return [false, 'Nominal harus lebih dari 0.'];
    }
    $ok = pb_q($c, "INSERT INTO pembayaran (nik, kode_kelas, jenis_id, bulan, tahun, metode, nominal, keterangan, input_role, input_by, input_nama)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?)",
        'ssiiisissss', $nik, $kelas, (int) $jenis['id'], $bulan, $tahun, $metode, $nominal, $ket, $role, $by, $nama);
    return $ok ? [true, 'Pembayaran ' . $jenis['nama'] . ' ' . pb_bulan($bulan) . ' ' . $tahun . ' untuk ' . $s[0]['nama'] . ' (' . pb_rp($nominal) . ') tersimpan.']
               : [false, 'Gagal menyimpan pembayaran.'];
}

/** Hapus: guru hanya entri yang ia input sendiri; admin semua. */
function pb_hapus($c, $id, $kelasBoleh, $role, $by)
{
    $r = pb_q($c, "SELECT * FROM pembayaran WHERE id=?", 'i', (int) $id);
    if (!$r || !in_array($r[0]['kode_kelas'], $kelasBoleh, true)) {
        return [false, 'Data tidak ditemukan.'];
    }
    if ($role === 'guru' && !($r[0]['input_role'] === 'guru' && $r[0]['input_by'] === $by)) {
        return [false, 'Guru hanya bisa menghapus data yang diinput sendiri.'];
    }
    pb_q($c, "DELETE FROM pembayaran WHERE id=?", 'i', (int) $id);
    return [true, 'Data pembayaran dihapus.'];
}

/** Tangani POST simpan/hapus. Return [ok, pesan] atau null bila tidak ada aksi. */
function pb_handle_post($c, $kelasBoleh, $role, $by, $nama)
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['pb_action'])) {
        return null;
    }
    if (!csrf_valid()) {
        return [false, 'Sesi formulir kedaluwarsa, silakan ulangi.'];
    }
    if ($_POST['pb_action'] === 'simpan') {
        return pb_simpan($c, $_POST, $kelasBoleh, $role, $by, $nama);
    }
    if ($_POST['pb_action'] === 'hapus') {
        return pb_hapus($c, (int) ($_POST['id'] ?? 0), $kelasBoleh, $role, $by);
    }
    return null;
}

/**
 * URL tujuan setelah POST. Jika simpan berhasil, tampilan pindah ke jenis/bulan/tahun
 * pembayaran yang baru disimpan dan baris siswanya disorot (?hl=nik).
 */
function pb_redirect_url($hasil)
{
    $path = strtok($_SERVER['REQUEST_URI'], '?');
    $q = $_GET;
    unset($q['hl']);
    if ($hasil[0] && ($_POST['pb_action'] ?? '') === 'simpan') {
        $q['jenis'] = (int) ($_POST['jenis_id'] ?? 0);
        $q['bulan'] = (int) ($_POST['bulan'] ?? 0);
        $q['tahun'] = (int) ($_POST['tahun'] ?? 0);
        $q['hl'] = (string) ($_POST['nik'] ?? '');
    }
    return $path . ($q ? '?' . http_build_query($q) : '');
}
