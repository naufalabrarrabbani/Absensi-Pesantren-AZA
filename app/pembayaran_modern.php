<?php
include '../include/koneksi.php';
session_start();
error_reporting(0);
require_once '../include/auth.php';
require_once '../include/pembayaran_lib.php';
require_once '../include/pembayaran_view.php';
require_once '../include/laporan_pembayaran.php';

require_admin('../');
$c = $GLOBALS["___mysqli_ston"];
ensure_schema($c);
$d_aplikasi = mysqli_fetch_array(mysqli_query($c, "SELECT * from aplikasi"));

// Admin boleh mengakses semua kelas (termasuk kode kelas siswa yang tidak ada di master kelas).
$semuaKelas = pb_semua_kelas($c);
$kodeBoleh = array_column($semuaKelas, 'kode_kelas');
foreach (pb_q($c, "SELECT DISTINCT job_title FROM karyawan WHERE job_title IS NOT NULL AND job_title <> ''") ?: [] as $r) {
    $kodeBoleh[] = $r['job_title'];
}
$kodeBoleh = array_values(array_unique($kodeBoleh));

$tab = in_array($_GET['tab'] ?? '', ['jenis', 'laporan'], true) ? $_GET['tab'] : 'rekap';

// --- Aksi master jenis pembayaran ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['jenis_action'])) {
    if (!csrf_valid()) {
        $_SESSION['pb_flash'] = [false, 'Sesi formulir kedaluwarsa, silakan ulangi.'];
    } else {
        $jn = trim($_POST['nama'] ?? '');
        $jnom = (int) preg_replace('/\D/', '', (string) ($_POST['nominal'] ?? '0'));
        $jbul = !empty($_POST['bulanan']) ? 1 : 0;
        $jakt = !empty($_POST['aktif']) ? 1 : 0;
        $jurut = (int) ($_POST['urutan'] ?? 0);
        if ($jn === '') {
            $_SESSION['pb_flash'] = [false, 'Nama jenis pembayaran wajib diisi.'];
        } elseif ($_POST['jenis_action'] === 'tambah') {
            pb_q($c, "INSERT INTO jenis_pembayaran (nama, nominal, bulanan, aktif, urutan) VALUES (?,?,?,?,?)", 'siiii', $jn, $jnom, $jbul, $jakt, $jurut);
            $_SESSION['pb_flash'] = [true, 'Jenis pembayaran "' . $jn . '" ditambahkan.'];
        } else {
            pb_q($c, "UPDATE jenis_pembayaran SET nama=?, nominal=?, bulanan=?, aktif=?, urutan=? WHERE id=?", 'siiiii', $jn, $jnom, $jbul, $jakt, $jurut, (int) $_POST['id']);
            $_SESSION['pb_flash'] = [true, 'Jenis pembayaran "' . $jn . '" diperbarui.'];
        }
    }
    header('Location: pembayaran_modern.php?tab=jenis');
    exit();
}

// --- Aksi input / hapus pembayaran ---
$hasil = pb_handle_post($c, $kodeBoleh, 'admin', $_SESSION['username'], $_SESSION['nama'] ?? $_SESSION['username']);
if ($hasil !== null) {
    $_SESSION['pb_flash'] = $hasil;
    header('Location: ' . pb_redirect_url($hasil));
    exit();
}

$jenisList = pb_jenis_list($c);
$jenisSemua = pb_jenis_list($c, false);
[$jenis, $bulan, $tahun] = pb_filter($c, $jenisList);
$kode = $_GET['kelas'] ?? '';
if ($kode !== '' && !in_array($kode, $kodeBoleh, true)) {
    $kode = '';
}
$qs = http_build_query(['jenis' => $jenis['id'] ?? 0, 'bulan' => $bulan, 'tahun' => $tahun]);

// --- Laporan tunggakan ---
if ($tab === 'laporan') {
    $lf = lp_filter($jenisList);
    $lpKode = (string) ($_GET['kelas'] ?? '');
    if (!in_array($lpKode, array_column($semuaKelas, 'kode_kelas'), true)) {
        $lpKode = $semuaKelas[0]['kode_kelas'] ?? '';
    }
    $lpKelas = null;
    foreach ($semuaKelas as $k) {
        if ($k['kode_kelas'] === $lpKode) {
            $lpKelas = $k;
        }
    }
    $lpNik = (string) ($_GET['nik'] ?? '');
    $lpDetail = $lpNik !== '' ? lp_detail_siswa($c, $lpNik, $kodeBoleh, $lf) : null;
    $lpRows = ($lpDetail || !$lpKelas) ? [] : lp_rekap_kelas($c, $lpKode, $lf);
    $lpBase = $_GET;
    unset($lpBase['nik']);
    $lpBase['tab'] = 'laporan';
    $lpBase['kelas'] = $lpKode;
}

$rekap = [];
$total = ['siswa' => 0, 'lunas' => 0, 'sebagian' => 0, 'belum' => 0, 'total' => 0];
$rows = [];
$kelasAktif = null;
if ($jenis && $tab === 'rekap') {
    if ($kode === '') {
        foreach ($semuaKelas as $k) {
            $s = pb_ringkas(pb_kelas_status($c, $k['kode_kelas'], $jenis, $bulan, $tahun));
            $rekap[] = ['kelas' => $k, 's' => $s];
            foreach ($total as $kk => $v) {
                $total[$kk] += $s[$kk];
            }
        }
    } else {
        $rows = pb_kelas_status($c, $kode, $jenis, $bulan, $tahun);
        $total = pb_ringkas($rows);
        $kelasAktif = ['kode_kelas' => $kode, 'nama_kelas' => $kode, 'wali_kelas' => ''];
        foreach ($semuaKelas as $k) {
            if ($k['kode_kelas'] === $kode) {
                $kelasAktif = $k;
            }
        }
    }
    $riwayat = pb_riwayat($c, $kode === '' ? $kodeBoleh : [$kode], 0, $bulan, $tahun, 100);
}
?>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= PB_JUDUL ?> - Pembayaran Siswa</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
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
    </style>
    <?php pb_css(); lp_css(); ?>
    <style>.pb-filter .form-control, .pb-card .form-control { padding:.375rem .75rem; border-width:1px; border-radius:.375rem; }</style>
    <link rel="stylesheet" href="assets/sidebar.css?v=3">
    <script src="assets/sidebar.js?v=1"></script>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <a href="#" class="sidebar-logo">
            <img src="../images/logo smp.png" alt="Logo">
            <span><?= PB_JUDUL ?></span>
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
        <a href="rekap_custom_modern.php" class="sidebar-item">
            <i class="fas fa-calendar-alt"></i>
            <span>Rekap Custom</span>
        </a>
        <a href="pembayaran_modern.php" class="sidebar-item active">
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

    <!-- Main Content -->


    <!-- Main Content -->
    <div class="main-content">
        <div class="page-header">
            <h1 class="mb-0">
                <i class="fas fa-money-bill-wave me-3"></i>Pembayaran Siswa
            </h1>
            <p class="mb-0 mt-2">Pantau dan input pembayaran siswa seluruh kelas</p>
        </div>

        <?php pb_flash(); ?>

        <ul class="nav nav-pills mb-3">
            <li class="nav-item"><a class="nav-link <?= $tab === 'rekap' ? 'active' : '' ?>" href="pembayaran_modern.php?<?= $qs ?>"><i class="fas fa-chart-pie me-1"></i> Rekap &amp; Input</a></li>
            <li class="nav-item"><a class="nav-link <?= $tab === 'laporan' ? 'active' : '' ?>" href="pembayaran_modern.php?tab=laporan<?= $kode !== '' ? '&kelas=' . urlencode($kode) : '' ?>"><i class="fas fa-file-invoice-dollar me-1"></i> Laporan Tunggakan</a></li>
            <li class="nav-item"><a class="nav-link <?= $tab === 'jenis' ? 'active' : '' ?>" href="pembayaran_modern.php?tab=jenis"><i class="fas fa-tags me-1"></i> Jenis Pembayaran</a></li>
        </ul>

        <?php if ($tab === 'laporan') {
            if (!$lpKelas) {
                echo '<div class="alert alert-warning">Belum ada kelas aktif.</div>';
            } elseif ($lpNik !== '' && !$lpDetail) {
                echo '<div class="alert alert-danger">Siswa tidak ditemukan.</div>';
            } elseif ($lpDetail) {
                lp_render_detail($lpDetail, $lf, 'pembayaran_modern.php?' . http_build_query($lpBase));
            } else {
                lp_render_filter($jenisList, $semuaKelas, $lpKode, $lf, ['tab' => 'laporan']);
                lp_render_rekap($lpRows, $lpKelas, $lf, fn($n) => 'pembayaran_modern.php?' . http_build_query($lpBase + ['nik' => $n]));
            }
        } elseif ($tab === 'jenis') { ?>
            <div class="pb-card">
                <h6><i class="fas fa-tags me-1"></i> Jenis Pembayaran</h6>
                <p class="small text-muted">Jenis <strong>bulanan</strong> dicek lunas per bulan (mis. SPP). Jenis non-bulanan dicek per tahun (mis. UAS, Studi Tour, SPMB).</p>
                <div class="table-responsive">
                    <table class="table pb-table align-middle">
                        <thead><tr><th>Urutan</th><th>Nama</th><th>Nominal (Rp)</th><th>Bulanan</th><th>Aktif</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($jenisSemua as $j) { $fid = 'jf' . (int) $j['id']; ?>
                            <tr>
                                <td data-l="Urutan" style="width:90px"><input form="<?= $fid ?>" type="number" name="urutan" class="form-control form-control-sm" value="<?= (int) $j['urutan'] ?>"></td>
                                <td data-l="Nama"><input form="<?= $fid ?>" type="text" name="nama" class="form-control form-control-sm" value="<?= e($j['nama']) ?>" required></td>
                                <td data-l="Nominal" style="width:160px"><input form="<?= $fid ?>" type="number" name="nominal" class="form-control form-control-sm" value="<?= (int) $j['nominal'] ?>" min="0"></td>
                                <td data-l="Bulanan"><input form="<?= $fid ?>" type="checkbox" class="form-check-input" name="bulanan" value="1" <?= $j['bulanan'] ? 'checked' : '' ?>></td>
                                <td data-l="Aktif"><input form="<?= $fid ?>" type="checkbox" class="form-check-input" name="aktif" value="1" <?= $j['aktif'] ? 'checked' : '' ?>></td>
                                <td class="text-end">
                                    <form method="post" id="<?= $fid ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="jenis_action" value="ubah">
                                        <input type="hidden" name="id" value="<?= (int) $j['id'] ?>">
                                        <button class="btn btn-sm btn-primary"><i class="fas fa-save"></i> Simpan</button>
                                    </form>
                                </td>
                            </tr>
                        <?php } ?>
                            <tr class="table-light">
                                <td data-l="Urutan"><input form="jfnew" type="number" name="urutan" class="form-control form-control-sm" value="<?= count($jenisSemua) + 1 ?>"></td>
                                <td data-l="Nama"><input form="jfnew" type="text" name="nama" class="form-control form-control-sm" placeholder="Jenis baru" required></td>
                                <td data-l="Nominal"><input form="jfnew" type="number" name="nominal" class="form-control form-control-sm" min="0" placeholder="0"></td>
                                <td data-l="Bulanan"><input form="jfnew" type="checkbox" class="form-check-input" name="bulanan" value="1"></td>
                                <td data-l="Aktif"><input form="jfnew" type="checkbox" class="form-check-input" name="aktif" value="1" checked></td>
                                <td class="text-end">
                                    <form method="post" id="jfnew">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="jenis_action" value="tambah">
                                        <button class="btn btn-sm btn-success"><i class="fas fa-plus"></i> Tambah</button>
                                    </form>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php } elseif (!$jenis) { ?>
            <div class="alert alert-warning">Belum ada jenis pembayaran aktif. Tambahkan di tab Jenis Pembayaran.</div>
        <?php } else { ?>

            <form method="get" class="pb-card pb-filter">
                <div class="row g-2 align-items-end">
                    <div class="col-6 col-md-4 col-xl-2">
                        <label class="form-label small mb-1">Kelas</label>
                        <select name="kelas" class="form-select">
                            <option value="">Semua kelas</option>
                            <?php foreach ($semuaKelas as $k) { ?>
                                <option value="<?= e($k['kode_kelas']) ?>" <?= $k['kode_kelas'] === $kode ? 'selected' : '' ?>><?= e($k['nama_kelas']) ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-4 col-xl-3">
                        <label class="form-label small mb-1">Pembayaran</label>
                        <select name="jenis" class="form-select">
                            <?php foreach ($jenisList as $j) { ?>
                                <option value="<?= $j['id'] ?>" <?= $j['id'] == $jenis['id'] ? 'selected' : '' ?>><?= e($j['nama']) ?> - <?= pb_rp($j['nominal']) ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-4 col-xl-2">
                        <label class="form-label small mb-1">Bulan</label>
                        <select name="bulan" class="form-select">
                            <?php foreach (pb_bulan() as $n => $b) { ?>
                                <option value="<?= $n ?>" <?= $n == $bulan ? 'selected' : '' ?>><?= $b ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-4 col-xl-2">
                        <label class="form-label small mb-1">Tahun</label>
                        <input type="number" name="tahun" class="form-control" value="<?= $tahun ?>" min="2020" max="2100">
                    </div>
                    <div class="col-6 col-md-4 col-xl-1 d-grid">
                        <button class="btn btn-primary" title="Tampilkan"><i class="fas fa-filter"></i></button>
                    </div>
                    <div class="col-6 col-md-4 col-xl-2 d-grid">
                        <a class="btn btn-outline-success" href="pembayaran_export.php?<?= e(http_build_query(['kelas' => $kode, 'jenis' => $jenis['id'], 'bulan' => $bulan, 'tahun' => $tahun])) ?>"><i class="fas fa-file-csv"></i> CSV</a>
                    </div>
                </div>
                <?php if (!$jenis['bulanan']) { ?>
                    <small class="text-muted d-block mt-2"><i class="fas fa-info-circle"></i> <?= e($jenis['nama']) ?> bukan tagihan bulanan: status dihitung dari semua pembayaran di tahun <?= $tahun ?>.</small>
                <?php } ?>
            </form>

            <?php pb_render_stats($total); ?>

            <?php if ($kode === '') { ?>
                <div class="pb-card">
                    <h6><i class="fas fa-school me-1"></i> Rekap per Kelas &middot; <?= e($jenis['nama']) ?> &middot; <?= $jenis['bulanan'] ? pb_bulan($bulan) . ' ' . $tahun : 'Tahun ' . $tahun ?></h6>
                    <div class="table-responsive">
                        <table class="table pb-table mb-0">
                            <thead><tr><th>Kelas</th><th>Wali Kelas</th><th>Siswa</th><th>Lunas</th><th>DP / Cicil</th><th>Belum</th><th>Terkumpul</th><th></th></tr></thead>
                            <tbody>
                            <?php foreach ($rekap as $r) {
                                $s = $r['s'];
                                $pct = $s['siswa'] ? round($s['lunas'] / $s['siswa'] * 100) : 0; ?>
                                <tr>
                                    <td data-l="Kelas"><strong><?= e($r['kelas']['nama_kelas']) ?></strong></td>
                                    <td data-l="Wali"><?= e($r['kelas']['wali_kelas'] ?: '-') ?><?= empty($r['kelas']['wali_nip']) ? ' <small class="text-warning" title="Belum tertaut akun guru"><i class="fas fa-unlink"></i></small>' : '' ?></td>
                                    <td data-l="Siswa"><?= $s['siswa'] ?></td>
                                    <td data-l="Lunas"><span class="pb-badge lunas"><?= $s['lunas'] ?></span> <small class="text-muted"><?= $pct ?>%</small></td>
                                    <td data-l="DP / Cicil"><span class="pb-badge sebagian"><?= $s['sebagian'] ?></span></td>
                                    <td data-l="Belum"><span class="pb-badge belum"><?= $s['belum'] ?></span></td>
                                    <td data-l="Terkumpul"><?= pb_rp($s['total']) ?></td>
                                    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="pembayaran_modern.php?<?= e($qs . '&kelas=' . urlencode($r['kelas']['kode_kelas'])) ?>">Detail</a></td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php } else {
                pb_render_siswa($rows, $jenis, $bulan, $tahun, $kelasAktif['nama_kelas'] . ($kelasAktif['wali_kelas'] ? ' (Wali: ' . $kelasAktif['wali_kelas'] . ')' : ''));
                pb_render_modal($jenisList, $jenis, $bulan, $tahun);
            } ?>

            <?php pb_render_riwayat($riwayat, 'admin', $_SESSION['username'], $kode === '', $jenis, $bulan, $tahun); ?>
        <?php } ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php pb_js(); ?>
</body>
</html>
