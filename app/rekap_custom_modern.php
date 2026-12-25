<?php
include '../include/koneksi.php';
session_start();
error_reporting(0);

if (!isset($_SESSION['level'])) {
    header('location:../login.php');
    exit();
}

$db = $GLOBALS["___mysqli_ston"];
$d_aplikasi = mysqli_fetch_array(mysqli_query($db, "SELECT * from aplikasi"));

$BULAN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
function bulan_label($ym, $bulan) {
    return $bulan[(int)substr($ym, 5, 2)] . ' ' . substr($ym, 0, 4);
}

// ---- Parameter ----
$tipe    = (isset($_GET['tipe']) && $_GET['tipe'] === 'guru') ? 'guru' : 'siswa';
$dari    = $_GET['dari'] ?? date('Y-01');
$sampai  = $_GET['sampai'] ?? date('Y-m');
$kelas   = $_GET['kelas'] ?? '';
$mapel   = $_GET['mapel'] ?? '';
$rincian = !empty($_GET['rincian']);
$format  = $_GET['format'] ?? 'html';
$submitted = isset($_GET['dari']) || isset($_GET['sampai']);

$MAX_BULAN = 24;
$error = '';
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $dari))   { $dari = date('Y-01'); }
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $sampai)) { $sampai = date('Y-m'); }
if ($dari > $sampai) { list($dari, $sampai) = [$sampai, $dari]; }

$months = [];
$cur = new DateTime($dari . '-01');
$endm = new DateTime($sampai . '-01');
while ($cur <= $endm) { $months[] = $cur->format('Y-m'); $cur->modify('+1 month'); }
if (count($months) > $MAX_BULAN) {
    $error = "Rentang maksimal $MAX_BULAN bulan. Dipersingkat otomatis.";
    $months = array_slice($months, 0, $MAX_BULAN);
    $sampai = end($months);
}
$range_start = $dari . '-01';
$range_end = date('Y-m-t', strtotime($sampai . '-01'));

// ---- Hitung rekap ----
$people = [];   // id => [id, nama, grup, bln => [ym => [h,i,s,a]]]
$generated = false;
if ($submitted) {
    $generated = true;
    // Klasifikasi baris absensi (urutan sama dengan rekap bulanan yang sudah ada)
    if ($tipe === 'siswa') {
        $else = 'NULL';
        $where = $kelas !== '' ? " WHERE k.job_title = '" . mysqli_real_escape_string($db, $kelas) . "'" : '';
        $q = mysqli_query($db, "SELECT k.nik AS id, k.nama, k.job_title AS grup FROM karyawan k $where ORDER BY k.nama ASC");
        while ($r = mysqli_fetch_assoc($q)) {
            $people[$r['id']] = ['id' => $r['id'], 'nama' => $r['nama'], 'grup' => $r['grup'], 'bln' => []];
        }
        $idcol = 'nik'; $table = 'absensi';
    } else {
        $else = "'alpha'";
        $where = $mapel !== '' ? " WHERE g.mata_pelajaran = '" . mysqli_real_escape_string($db, $mapel) . "'" : '';
        $q = mysqli_query($db, "SELECT g.nip AS id, g.nama, g.mata_pelajaran AS grup FROM guru g $where ORDER BY g.nama ASC");
        while ($r = mysqli_fetch_assoc($q)) {
            $people[$r['id']] = ['id' => $r['id'], 'nama' => $r['nama'], 'grup' => $r['grup'], 'bln' => []];
        }
        $idcol = 'nip'; $table = 'absensi_guru';
    }
    foreach ($people as $pid => $_) {
        foreach ($months as $ym) { $people[$pid]['bln'][$ym] = [0, 0, 0, 0]; }  // hadir, izin, sakit, alpha
    }
    $idx = ['hadir' => 0, 'izin' => 1, 'sakit' => 2, 'alpha' => 3];

    $sql = "SELECT a.$idcol AS id, a.tanggal,
                   CASE
                     WHEN a.ijin IS NOT NULL AND a.ijin <> '' THEN 'izin'
                     WHEN a.masuk IS NOT NULL AND a.status_tidak_masuk IS NULL THEN 'hadir'
                     WHEN a.status_tidak_masuk IN ('izin','sakit','alpha') THEN a.status_tidak_masuk
                     ELSE $else
                   END AS st
            FROM $table a
            WHERE a.tanggal BETWEEN '$range_start' AND '$range_end'";
    $rows = mysqli_query($db, $sql);

    if ($tipe === 'siswa') {
        while ($r = mysqli_fetch_assoc($rows)) {
            if ($r['st'] === null || !isset($people[$r['id']])) continue;
            $ym = substr($r['tanggal'], 0, 7);
            $people[$r['id']]['bln'][$ym][$idx[$r['st']]]++;
        }
    } else {
        // Guru: hari kerja (Sen-Jum) tanpa data dihitung Alpha; bulan berjalan sampai hari ini
        $today = new DateTime('today');
        $weekdays = [];   // ym => [tanggal => true]
        foreach ($months as $ym) {
            $d = new DateTime($ym . '-01');
            $last = new DateTime($d->format('Y-m-t'));
            if ($last > $today) $last = clone $today;
            $weekdays[$ym] = [];
            for (; $d <= $last; $d->modify('+1 day')) {
                if ((int)$d->format('N') <= 5) $weekdays[$ym][$d->format('Y-m-d')] = true;
            }
        }
        $seen = [];   // id => [tanggal => st]
        while ($r = mysqli_fetch_assoc($rows)) {
            if (!isset($people[$r['id']])) continue;
            $seen[$r['id']][$r['tanggal']] = $r['st'];
        }
        foreach ($people as $pid => $_) {
            foreach ($months as $ym) {
                foreach ($weekdays[$ym] as $tgl => $__) {
                    $st = $seen[$pid][$tgl] ?? 'alpha';
                    $people[$pid]['bln'][$ym][$idx[$st]]++;
                }
            }
            // Hadir di hari non-kerja tetap dihitung
            foreach (($seen[$pid] ?? []) as $tgl => $st) {
                $ym = substr($tgl, 0, 7);
                if ($st === 'hadir' && !isset($weekdays[$ym][$tgl])) $people[$pid]['bln'][$ym][0]++;
            }
        }
    }
    // Total per orang & keseluruhan
    $grand = [0, 0, 0, 0];
    foreach ($people as $pid => $p) {
        $t = [0, 0, 0, 0];
        foreach ($p['bln'] as $c) { for ($i = 0; $i < 4; $i++) $t[$i] += $c[$i]; }
        $all = array_sum($t);
        $people[$pid]['tot'] = $t;
        $people[$pid]['pct'] = $all > 0 ? round($t[0] / $all * 100, 1) : 0;
        for ($i = 0; $i < 4; $i++) $grand[$i] += $t[$i];
    }
    $grand_all = array_sum($grand);
    $grand_pct = $grand_all > 0 ? round($grand[0] / $grand_all * 100, 1) : 0;
}

$periode_label = bulan_label($months[0], $BULAN) . (count($months) > 1 ? ' - ' . bulan_label(end($months), $BULAN) : '');
$filter_label = '';
if ($tipe === 'siswa' && $kelas !== '') {
    $kr = mysqli_fetch_assoc(mysqli_query($db, "SELECT nama_kelas FROM kelas WHERE kode_kelas = '" . mysqli_real_escape_string($db, $kelas) . "'"));
    $filter_label = 'Kelas: ' . ($kr ? $kr['nama_kelas'] : $kelas);
} elseif ($tipe === 'guru' && $mapel !== '') {
    $filter_label = 'Mata Pelajaran: ' . $mapel;
}

// ---- CSV ----
if ($generated && $format === 'csv') {
    $fname = 'Rekap_' . ucfirst($tipe) . '_' . $months[0] . '_sd_' . end($months) . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $fname . '"');
    $safe = function ($v) { $v = (string)$v; return ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) ? "'" . $v : $v; };
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $hdr = ['No', $tipe === 'siswa' ? 'NISN' : 'NIP', $tipe === 'siswa' ? 'Nama Siswa' : 'Nama Guru', $tipe === 'siswa' ? 'Kelas' : 'Mata Pelajaran'];
    if ($rincian) {
        foreach ($months as $ym) { foreach (['Hadir', 'Izin', 'Sakit', 'Alpha'] as $s) $hdr[] = bulan_label($ym, $BULAN) . ' ' . $s; }
    }
    array_push($hdr, 'Total Hadir', 'Total Izin', 'Total Sakit', 'Total Alpha', 'Persentase (%)');
    fputcsv($out, $hdr);
    $no = 1;
    foreach ($people as $p) {
        $row = [$no++, $safe($p['id']), $safe($p['nama']), $safe($p['grup'])];
        if ($rincian) { foreach ($months as $ym) { foreach ($p['bln'][$ym] as $v) $row[] = $v; } }
        array_push($row, $p['tot'][0], $p['tot'][1], $p['tot'][2], $p['tot'][3], $p['pct']);
        fputcsv($out, $row);
    }
    fclose($out);
    exit();
}

// Preset periode
$ty = (int)date('Y'); $tm = (int)date('n');
$ay = $tm >= 7 ? $ty : $ty - 1;   // tahun awal tahun ajaran berjalan
$presets = [
    'Bulan Ini'       => [date('Y-m'), date('Y-m')],
    '3 Bulan Terakhir'=> [date('Y-m', strtotime('first day of -2 months')), date('Y-m')],
    'Semester Ganjil' => ["$ay-07", "$ay-12"],
    'Semester Genap'  => [($ay + 1) . '-01', ($ay + 1) . '-06'],
    'Tahun Ini'       => ["$ty-01", "$ty-12"],
];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($d_aplikasi['nama_aplikasi']); ?> - Rekap Custom</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #F8F8FA;
            overflow-x: hidden;
        }

        .sidebar {
            background-color: #fff;
            padding: 50px 20px;
            height: 100vh;
            overflow-y: scroll;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 2;
            width: 260px;
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
        }

        .sidebar-logo {
            display: flex;
            justify-content: center;
            align-items: center;
            text-decoration: none;
            margin-bottom: 30px;
            flex-direction: column;
        }

        .sidebar-logo img {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            object-fit: cover;
            margin-bottom: 10px;
        }

        .sidebar-logo span {
            font-weight: 700;
            font-size: 16px;
            color: #121F3E;
            text-align: center;
        }

        .sidebar-title {
            font-weight: 400;
            font-size: 14px;
            color: #ABB3C4;
            margin: 40px 0 12px 0;
        }

        .sidebar-item {
            text-decoration: none;
            display: flex;
            align-items: center;
            height: 46px;
            border-radius: 16px;
            padding: 0 16px;
            margin-bottom: 8px;
            transition: all 0.3s ease;
            color: #121F3E;
        }

        .sidebar-item:hover {
            background: #f8f9fa;
            color: #121F3E;
            text-decoration: none;
        }

        .sidebar-item.active {
            background: #4640DE;
            color: #fff;
        }

        .sidebar-item i {
            width: 18px;
            margin-right: 20px;
            font-size: 18px;
        }

        .main-content {
            margin-left: 260px;
            padding: 50px 40px;
        }

        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 20px;
            margin-bottom: 30px;
        }

        .stats-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease;
        }

        .stats-card:hover {
            transform: translateY(-5px);
        }

        .stats-number {
            font-size: 32px;
            font-weight: 700;
            color: #121F3E;
        }

        .stats-label {
            color: #ABB3C4;
            font-size: 14px;
            margin-top: 5px;
        }

        .data-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }

        .btn-modern {
            border-radius: 12px;
            padding: 10px 20px;
            font-weight: 500;
            border: none;
            transition: all 0.3s ease;
        }

        .btn-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .btn-modern.primary {
            background: #4640DE;
            color: white;
        }

        .btn-modern.success {
            background: #4CAF50;
            color: white;
        }

        .btn-modern.warning {
            background: #FF9800;
            color: white;
        }

        .btn-modern.danger {
            background: #F44336;
            color: white;
        }

        .form-control {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
        }

        .form-control:focus {
            border-color: #4640DE;
            box-shadow: 0 0 0 0.2rem rgba(70, 64, 222, 0.25);
        }

        .modal-content {
            border-radius: 20px;
            border: none;
        }

        .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 20px 20px 0 0;
        }

        .table-modern {
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        }

        .table-modern thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .table-modern th {
            border: none;
            padding: 15px;
            font-weight: 600;
        }

        .table-modern td {
            border: none;
            padding: 15px;
            vertical-align: middle;
        }

        .table-modern tbody tr {
            border-bottom: 1px solid #f8f9fa;
        }

        .table-modern tbody tr:hover {
            background-color: #f8f9fa;
        }

        .badge-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        .badge-aktif {
            background-color: #e8f5e8;
            color: #4CAF50;
        }

        .badge-nonaktif {
            background-color: #ffebee;
            color: #F44336;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
        }

        .action-buttons .btn {
            padding: 8px 12px;
            border-radius: 8px;
            border: none;
            font-size: 14px;
        }
    
        .recap-table { font-size: 13px; }
        .recap-table th, .recap-table td { text-align: center; }
        .recap-table td.text-left, .recap-table th.text-left { text-align: left; }
        .recap-table tfoot td { background: #eceafc; font-weight: 700; }
        .month-cell { font-size: 12px; white-space: nowrap; color: #555; }
        .preset-btn { border-radius: 20px; font-size: 13px; padding: 4px 14px; }
        .print-only { display: none; }
        @media print {
            @page { size: A4 <?= $rincian ? 'landscape' : 'portrait'; ?>; margin: 10mm; }
            .sidebar, .no-print { display: none !important; }
            .main-content { margin-left: 0; padding: 0; }
            body { background: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .data-card { box-shadow: none; padding: 0; }
            .print-only { display: block; }
            .page-header { display: none; }
            .recap-table { font-size: 10px; }
        }
    </style>
    <link rel="stylesheet" href="assets/sidebar.css?v=3">
    <script src="assets/sidebar.js?v=1"></script>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <a href="#" class="sidebar-logo">
            <img src="../images/logo smp.png" alt="Logo">
            <span><?= $d_aplikasi['nama_aplikasi']; ?></span>
        </a>

        <h5 class="sidebar-title">Daily Use</h5>
        <a href="home_modern.php" class="sidebar-item">
            <i class="fas fa-th"></i>
            <span>Overview</span>
        </a>
        <a href="karyawan_modern.php" class="sidebar-item">
            <i class="fas fa-users"></i>
            <span>Siswa</span>
        </a>
        <a href="guru_modern.php" class="sidebar-item">
            <i class="fas fa-chalkboard-teacher"></i>
            <span>Guru</span>
        </a>
        <a href="absensi_modern.php" class="sidebar-item">
            <i class="fas fa-clipboard-list"></i>
            <span>Absensi Siswa</span>
        </a>
        <a href="absensi_guru_modern.php" class="sidebar-item">
            <i class="fas fa-calendar-check"></i>
            <span>Absensi Guru</span>
        </a>
        <a href="pulang_massal_modern.php" class="sidebar-item">
            <i class="fas fa-door-open"></i>
            <span>Jam Pulang Massal</span>
        </a>
        <a href="rekap_custom_modern.php" class="sidebar-item active">
            <i class="fas fa-calendar-alt"></i>
            <span>Rekap Custom</span>
        </a>
        <a href="pembayaran_modern.php" class="sidebar-item">
            <i class="fas fa-money-bill-wave"></i>
            <span>Pembayaran Siswa</span>
        </a>

        <h5 class="sidebar-title">Master Data</h5>
        <a href="kelas_modern.php" class="sidebar-item">
            <i class="fas fa-school"></i>
            <span>Kelas</span>
        </a>
        <a href="mata_pelajaran_modern.php" class="sidebar-item">
            <i class="fas fa-book"></i>
            <span>Mata Pelajaran</span>
        </a>
        <a href="area_modern.php" class="sidebar-item">
            <i class="fas fa-map-marker-alt"></i>
            <span>Area</span>
        </a>
        <a href="generate_qr.php" class="sidebar-item">
            <i class="fas fa-qrcode"></i>
            <span>Generate QR</span>
        </a>

        <h5 class="sidebar-title">Others</h5>
        <a href="setting_modern.php" class="sidebar-item">
            <i class="fas fa-cog"></i>
            <span>Settings</span>
        </a>
        <a href="../controllers/logout.php" class="sidebar-item">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>

    <div class="main-content">
        <div class="page-header">
            <h1 class="mb-0"><i class="fas fa-calendar-alt me-3"></i>Rekap Custom</h1>
            <p class="mb-0 mt-2">Rekap absensi siswa atau guru untuk rentang bulan yang Anda pilih</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-warning no-print"><i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Filter -->
        <div class="data-card mb-4 no-print">
            <form method="get" id="rekapForm">
                <div class="row g-3 align-items-end">
                    <div class="col-sm-6 col-xl-3">
                        <label class="form-label">Rekap</label>
                        <select class="form-select" name="tipe" id="tipe">
                            <option value="siswa" <?= $tipe === 'siswa' ? 'selected' : ''; ?>>Siswa</option>
                            <option value="guru" <?= $tipe === 'guru' ? 'selected' : ''; ?>>Guru</option>
                        </select>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <label class="form-label">Dari Bulan</label>
                        <input type="month" class="form-control" name="dari" id="dari" value="<?= htmlspecialchars($dari); ?>" required>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <label class="form-label">Sampai Bulan</label>
                        <input type="month" class="form-control" name="sampai" id="sampai" value="<?= htmlspecialchars($sampai); ?>" required>
                    </div>
                    <div class="col-sm-6 col-xl-3" id="kelasBox">
                        <label class="form-label">Kelas</label>
                        <select class="form-select" name="kelas" id="kelas">
                            <option value="">-- Semua Kelas --</option>
                            <?php
                            $kq = mysqli_query($db, "SELECT DISTINCT k.kode_kelas, k.nama_kelas FROM kelas k INNER JOIN karyawan kar ON kar.job_title = k.kode_kelas ORDER BY k.nama_kelas ASC");
                            while ($kr = mysqli_fetch_assoc($kq)) {
                                $sel = $kr['kode_kelas'] === $kelas ? 'selected' : '';
                                echo '<option value="' . htmlspecialchars($kr['kode_kelas']) . '" ' . $sel . '>' . htmlspecialchars($kr['nama_kelas']) . ' (' . htmlspecialchars($kr['kode_kelas']) . ')</option>';
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-sm-6 col-xl-3" id="mapelBox">
                        <label class="form-label">Mata Pelajaran</label>
                        <select class="form-select" name="mapel" id="mapel">
                            <option value="">-- Semua Mata Pelajaran --</option>
                            <?php
                            $mq = mysqli_query($db, "SELECT DISTINCT mata_pelajaran FROM guru WHERE mata_pelajaran IS NOT NULL AND mata_pelajaran <> '' ORDER BY mata_pelajaran ASC");
                            while ($mr = mysqli_fetch_assoc($mq)) {
                                $sel = $mr['mata_pelajaran'] === $mapel ? 'selected' : '';
                                echo '<option value="' . htmlspecialchars($mr['mata_pelajaran']) . '" ' . $sel . '>' . htmlspecialchars($mr['mata_pelajaran']) . '</option>';
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                    <span class="text-muted me-1" style="font-size:13px;">Pilih cepat:</span>
                    <?php foreach ($presets as $label => $p): ?>
                        <button type="button" class="btn btn-outline-primary preset-btn" data-dari="<?= $p[0]; ?>" data-sampai="<?= $p[1]; ?>"><?= $label; ?></button>
                    <?php endforeach; ?>
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-between mt-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="rincian" value="1" id="rincian" <?= $rincian ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="rincian">Tampilkan rincian per bulan (Hadir/Izin/Sakit/Alpha)</label>
                    </div>
                    <button type="submit" class="btn btn-modern primary"><i class="fas fa-search me-2"></i>Tampilkan Rekap</button>
                </div>
            </form>
        </div>

        <?php if ($generated): ?>
        <div class="data-card">
            <div class="d-flex flex-wrap gap-3 justify-content-between align-items-center mb-3 no-print">
                <h3 class="mb-0"><i class="fas fa-list me-2"></i>Hasil Rekap <?= $tipe === 'siswa' ? 'Siswa' : 'Guru'; ?></h3>
                <div class="d-flex gap-2">
                    <a class="btn btn-modern success" href="?<?= htmlspecialchars(http_build_query(array_merge($_GET, ['format' => 'csv']))); ?>"><i class="fas fa-file-excel me-2"></i>Download Excel (CSV)</a>
                    <button class="btn btn-modern danger" onclick="window.print()"><i class="fas fa-file-pdf me-2"></i>Print / Save as PDF</button>
                </div>
            </div>

            <div class="text-center mb-4">
                <h4 class="mb-1" style="color:#4640DE; font-weight:700;"><?= htmlspecialchars($d_aplikasi['nama_aplikasi']); ?></h4>
                <div style="font-size:16px;">Rekap Absensi <?= $tipe === 'siswa' ? 'Siswa' : 'Guru'; ?></div>
                <div style="font-size:15px;">Periode: <strong><?= htmlspecialchars($periode_label); ?></strong> (<?= count($months); ?> bulan)</div>
                <?php if ($filter_label): ?><div><?= htmlspecialchars($filter_label); ?></div><?php endif; ?>
            </div>

            <div class="table-responsive">
                <table class="table table-modern recap-table">
                    <thead>
                        <tr>
                            <th rowspan="<?= $rincian ? 2 : 1; ?>">No</th>
                            <th rowspan="<?= $rincian ? 2 : 1; ?>"><?= $tipe === 'siswa' ? 'NISN' : 'NIP'; ?></th>
                            <th rowspan="<?= $rincian ? 2 : 1; ?>" class="text-left"><?= $tipe === 'siswa' ? 'Nama Siswa' : 'Nama Guru'; ?></th>
                            <th rowspan="<?= $rincian ? 2 : 1; ?>"><?= $tipe === 'siswa' ? 'Kelas' : 'Mata Pelajaran'; ?></th>
                            <?php if ($rincian): foreach ($months as $ym): ?>
                                <th><?= htmlspecialchars(substr($BULAN[(int)substr($ym, 5, 2)], 0, 3) . ' ' . substr($ym, 2, 2)); ?></th>
                            <?php endforeach; endif; ?>
                            <th rowspan="<?= $rincian ? 2 : 1; ?>">Hadir</th>
                            <th rowspan="<?= $rincian ? 2 : 1; ?>">Izin</th>
                            <th rowspan="<?= $rincian ? 2 : 1; ?>">Sakit</th>
                            <th rowspan="<?= $rincian ? 2 : 1; ?>">Alpha</th>
                            <th rowspan="<?= $rincian ? 2 : 1; ?>">%</th>
                        </tr>
                        <?php if ($rincian): ?>
                        <tr>
                            <?php foreach ($months as $ym): ?><th style="font-weight:400;font-size:11px;">H / I / S / A</th><?php endforeach; ?>
                        </tr>
                        <?php endif; ?>
                    </thead>
                    <tbody>
                        <?php if (!$people): ?>
                            <tr><td colspan="<?= 9 + ($rincian ? count($months) : 0); ?>" class="text-center text-muted py-4">Tidak ada data untuk filter ini.</td></tr>
                        <?php endif; ?>
                        <?php $no = 1; foreach ($people as $p): ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td><?= htmlspecialchars($p['id']); ?></td>
                            <td class="text-left"><?= htmlspecialchars($p['nama']); ?></td>
                            <td><?= htmlspecialchars($p['grup'] ?: '-'); ?></td>
                            <?php if ($rincian): foreach ($months as $ym): $c = $p['bln'][$ym]; ?>
                                <td class="month-cell"><?= $c[0]; ?> / <?= $c[1]; ?> / <?= $c[2]; ?> / <?= $c[3]; ?></td>
                            <?php endforeach; endif; ?>
                            <td><?= $p['tot'][0]; ?></td>
                            <td><?= $p['tot'][1]; ?></td>
                            <td><?= $p['tot'][2]; ?></td>
                            <td><?= $p['tot'][3]; ?></td>
                            <td><?= $p['pct']; ?>%</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <?php if ($people): ?>
                    <tfoot>
                        <tr>
                            <td colspan="<?= 4 + ($rincian ? count($months) : 0); ?>">TOTAL (<?= count($people); ?> <?= $tipe === 'siswa' ? 'siswa' : 'guru'; ?>)</td>
                            <td><?= $grand[0]; ?></td><td><?= $grand[1]; ?></td><td><?= $grand[2]; ?></td><td><?= $grand[3]; ?></td>
                            <td><?= $grand_pct; ?>%</td>
                        </tr>
                    </tfoot>
                    <?php endif; ?>
                </table>
            </div>

            <div class="text-muted mt-3" style="font-size:12px;">
                <?php if ($tipe === 'guru'): ?>
                    Alpha guru = hari kerja (Senin-Jumat) tanpa data absensi; bulan berjalan dihitung sampai hari ini; hari libur tidak dikenali.
                <?php else: ?>
                    Alpha siswa = hari yang ditandai tidak masuk (alpha); hari tanpa data tidak dihitung.
                <?php endif; ?>
                Persentase = Hadir / (Hadir + Izin + Sakit + Alpha). Dicetak: <?= date('d-m-Y H:i'); ?>.
            </div>
        </div>
        <?php else: ?>
            <div class="data-card text-center text-muted py-5 no-print">
                <i class="fas fa-calendar-alt fa-3x mb-3" style="color:#c9c6f5;"></i>
                <div>Pilih jenis rekap dan rentang bulan, lalu klik <strong>Tampilkan Rekap</strong>.</div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const tipe = document.getElementById('tipe');
        function syncTipe() {
            const siswa = tipe.value === 'siswa';
            document.getElementById('kelasBox').style.display = siswa ? '' : 'none';
            document.getElementById('mapelBox').style.display = siswa ? 'none' : '';
            document.getElementById('kelas').disabled = !siswa;
            document.getElementById('mapel').disabled = siswa;
        }
        tipe.addEventListener('change', syncTipe);
        syncTipe();

        document.querySelectorAll('.preset-btn').forEach(function (b) {
            b.addEventListener('click', function () {
                document.getElementById('dari').value = b.dataset.dari;
                document.getElementById('sampai').value = b.dataset.sampai;
            });
        });

        document.getElementById('rekapForm').addEventListener('submit', function (e) {
            const d = document.getElementById('dari').value, s = document.getElementById('sampai').value;
            if (!d || !s) { e.preventDefault(); alert('Pilih bulan awal dan akhir.'); }
        });
    </script>
</body>
</html>
