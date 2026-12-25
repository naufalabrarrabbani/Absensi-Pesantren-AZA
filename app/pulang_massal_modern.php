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

if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
$ZERO = '0000-00-00 00:00:00';
$today = date('Y-m-d');

// ---------- Proses simpan (POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggal = $_POST['tanggal'] ?? '';
    $kelas   = $_POST['kelas'] ?? '';
    $jam     = $_POST['jam_pulang'] ?? '';
    $niks    = isset($_POST['nik']) && is_array($_POST['nik']) ? array_values(array_unique($_POST['nik'])) : [];
    $back = 'pulang_massal_modern.php?tanggal=' . urlencode($tanggal) . ($kelas !== '' ? '&kelas=' . urlencode($kelas) : '');
    $flash = null;

    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $flash = ['danger', 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.'];
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || !checkdate((int)substr($tanggal, 5, 2), (int)substr($tanggal, 8, 2), (int)substr($tanggal, 0, 4))) {
        $flash = ['danger', 'Tanggal tidak valid.'];
    } elseif ($tanggal > $today) {
        $flash = ['danger', 'Tanggal tidak boleh di masa depan.'];
    } elseif (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $jam)) {
        $flash = ['danger', 'Jam pulang tidak valid.'];
    } elseif (!$niks) {
        $flash = ['warning', 'Tidak ada siswa yang dipilih.'];
    } else {
        $pulang = $tanggal . ' ' . $jam . ':00';
        if ($pulang > date('Y-m-d H:i:s')) {
            $flash = ['danger', 'Jam pulang ' . $jam . ' belum tercapai. Pilih jam yang sudah lewat.'];
        } else {
            $by = substr($_SESSION['username'] ?? 'admin', 0, 10);
            // Hanya baris yang: sudah masuk, belum pulang, bukan sakit/izin/alpha, dan jam masuk < jam pulang
            $upd = mysqli_prepare($db, "UPDATE absensi SET pulang = ?, update_by = ?, tw = NOW()
                WHERE nik = ? AND tanggal = ? AND masuk IS NOT NULL AND masuk <> '$ZERO' AND masuk < ?
                  AND (pulang IS NULL OR pulang = '$ZERO')
                  AND status_tidak_masuk IS NULL AND (ijin IS NULL OR ijin = '')");
            $nm = mysqli_prepare($db, "SELECT nama FROM karyawan WHERE nik = ?");
            $ok = 0; $skipped = [];
            foreach ($niks as $nik) {
                $nik = (string)$nik;
                mysqli_stmt_bind_param($upd, 'sssss', $pulang, $by, $nik, $tanggal, $pulang);
                mysqli_stmt_execute($upd);
                if (mysqli_stmt_affected_rows($upd) > 0) { $ok += mysqli_stmt_affected_rows($upd) > 0 ? 1 : 0; }
                else {
                    mysqli_stmt_bind_param($nm, 's', $nik);
                    mysqli_stmt_execute($nm);
                    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($nm));
                    $skipped[] = $row ? $row['nama'] : $nik;
                }
            }
            $msg = "Jam pulang $jam berhasil disimpan untuk $ok siswa.";
            if ($skipped) $msg .= ' ' . count($skipped) . ' siswa dilewati (jam masuknya lebih lambat dari jam pulang, atau datanya sudah berubah).';
            $flash = [$ok > 0 ? 'success' : 'warning', $msg, $skipped];
        }
    }
    $_SESSION['flash'] = $flash;
    header('location:' . $back);
    exit();
}

// ---------- Tampilan (GET) ----------
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$tanggal = $_GET['tanggal'] ?? $today;
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || !checkdate((int)substr($tanggal, 5, 2), (int)substr($tanggal, 8, 2), (int)substr($tanggal, 0, 4)) || $tanggal > $today) {
    $tanggal = $today;
}
$kelas = $_GET['kelas'] ?? '';

// Ringkasan hari itu (semua kelas)
$st = mysqli_prepare($db, "SELECT
        SUM(masuk IS NOT NULL AND masuk <> '$ZERO' AND status_tidak_masuk IS NULL AND (ijin IS NULL OR ijin = '')) AS masuk,
        SUM(masuk IS NOT NULL AND masuk <> '$ZERO' AND status_tidak_masuk IS NULL AND (ijin IS NULL OR ijin = '') AND pulang IS NOT NULL AND pulang <> '$ZERO') AS sudah_pulang
      FROM absensi WHERE tanggal = ?");
mysqli_stmt_bind_param($st, 's', $tanggal);
mysqli_stmt_execute($st);
$sum = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
$total_masuk = (int)$sum['masuk'];
$sudah_pulang = (int)$sum['sudah_pulang'];

// Siswa yang berhak: sudah masuk & belum pulang
$sql = "SELECT k.nik, k.nama, k.job_title, COALESCE(kl.nama_kelas, k.job_title) AS kelas_nama, a.masuk
        FROM absensi a
        JOIN karyawan k ON k.nik = a.nik
        LEFT JOIN kelas kl ON kl.kode_kelas = k.job_title
        WHERE a.tanggal = ? AND a.masuk IS NOT NULL AND a.masuk <> '$ZERO'
          AND (a.pulang IS NULL OR a.pulang = '$ZERO')
          AND a.status_tidak_masuk IS NULL AND (a.ijin IS NULL OR a.ijin = '')";
if ($kelas !== '') { $sql .= " AND k.job_title = ?"; }
$sql .= " ORDER BY kelas_nama ASC, k.nama ASC";
$st = mysqli_prepare($db, $sql);
if ($kelas !== '') { mysqli_stmt_bind_param($st, 'ss', $tanggal, $kelas); } else { mysqli_stmt_bind_param($st, 's', $tanggal); }
mysqli_stmt_execute($st);
$res = mysqli_stmt_get_result($st);
$eligible = [];
while ($r = mysqli_fetch_assoc($res)) { $eligible[] = $r; }
$belum_pulang_semua = $total_masuk - $sudah_pulang;

// Daftar kelas
$kelas_list = [];
$kq = mysqli_query($db, "SELECT DISTINCT kar.job_title AS kode, COALESCE(k.nama_kelas, kar.job_title) AS nama FROM karyawan kar LEFT JOIN kelas k ON k.kode_kelas = kar.job_title WHERE kar.job_title IS NOT NULL AND kar.job_title <> '' ORDER BY nama ASC");
while ($r = mysqli_fetch_assoc($kq)) { $kelas_list[] = $r; }

$BULAN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$tgl_label = date('j', strtotime($tanggal)) . ' ' . $BULAN[(int)date('n', strtotime($tanggal))] . ' ' . date('Y', strtotime($tanggal));
$jam_default = ($tanggal === $today) ? date('H:i') : '14:00';
$jam_max = ($tanggal === $today) ? date('H:i') : '';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($d_aplikasi['nama_aplikasi']); ?> - Jam Pulang Massal</title>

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
    
        .time-input { font-size: 22px; font-weight: 600; max-width: 170px; text-align: center; }
        .chip { border-radius: 20px; font-size: 13px; padding: 4px 14px; }
        .table-scroll { max-height: 520px; overflow-y: auto; }
        .table-modern thead th { position: sticky; top: 0; z-index: 1; }
        .sticky-bar { position: sticky; bottom: 0; background: #fff; padding-top: 14px; border-top: 1px solid #eef0f6; }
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
        <a href="pulang_massal_modern.php" class="sidebar-item active">
            <i class="fas fa-door-open"></i>
            <span>Jam Pulang Massal</span>
        </a>
        <a href="rekap_custom_modern.php" class="sidebar-item">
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
            <h1 class="mb-0"><i class="fas fa-door-open me-3"></i>Jam Pulang Massal</h1>
            <p class="mb-0 mt-2">Isi jam pulang sekaligus untuk siswa yang sudah absen masuk dan belum absen pulang</p>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?= htmlspecialchars($flash[0]); ?> alert-dismissible fade show">
                <i class="fas fa-info-circle me-2"></i><?= htmlspecialchars($flash[1]); ?>
                <?php if (!empty($flash[2])): ?>
                    <div class="mt-2" style="font-size:13px;">Dilewati: <?= htmlspecialchars(implode(', ', $flash[2])); ?></div>
                <?php endif; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Ringkasan -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="stats-card"><div class="d-flex justify-content-between align-items-center">
                    <div><div class="stats-number"><?= $total_masuk; ?></div><div class="stats-label">Sudah Absen Masuk</div></div>
                    <div class="text-primary"><i class="fas fa-sign-in-alt fa-2x"></i></div></div></div>
            </div>
            <div class="col-md-4">
                <div class="stats-card"><div class="d-flex justify-content-between align-items-center">
                    <div><div class="stats-number"><?= $sudah_pulang; ?></div><div class="stats-label">Sudah Absen Pulang</div></div>
                    <div class="text-success"><i class="fas fa-check-circle fa-2x"></i></div></div></div>
            </div>
            <div class="col-md-4">
                <div class="stats-card"><div class="d-flex justify-content-between align-items-center">
                    <div><div class="stats-number"><?= $belum_pulang_semua; ?></div><div class="stats-label">Belum Absen Pulang</div></div>
                    <div class="text-warning"><i class="fas fa-hourglass-half fa-2x"></i></div></div></div>
            </div>
        </div>

        <div class="data-card">
            <!-- Filter tanggal & kelas -->
            <form method="get" id="filterForm" class="row g-3 align-items-end mb-4">
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label">Tanggal</label>
                    <input type="date" class="form-control" name="tanggal" value="<?= htmlspecialchars($tanggal); ?>" max="<?= $today; ?>" onchange="this.form.submit()">
                </div>
                <div class="col-sm-6 col-lg-4">
                    <label class="form-label">Kelas</label>
                    <select class="form-select" name="kelas" onchange="this.form.submit()">
                        <option value="">-- Semua Kelas --</option>
                        <?php foreach ($kelas_list as $k): ?>
                            <option value="<?= htmlspecialchars($k['kode']); ?>" <?= $k['kode'] === $kelas ? 'selected' : ''; ?>><?= htmlspecialchars($k['nama']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-lg-5 text-muted" style="font-size:13px;">
                    <?= htmlspecialchars($tgl_label); ?>: <strong><?= count($eligible); ?></strong> siswa<?= $kelas !== '' ? ' pada kelas ini' : ''; ?> siap diisi jam pulangnya.
                    Siswa sakit/izin/alpha dan yang sudah punya jam pulang tidak ikut.
                </div>
            </form>

            <?php if (!$eligible): ?>
                <div class="text-center text-muted py-5">
                    <i class="fas fa-check-double fa-3x mb-3" style="color:#c9c6f5;"></i>
                    <div>Tidak ada siswa yang perlu diisi jam pulangnya untuk filter ini.</div>
                </div>
            <?php else: ?>
            <form method="post" id="pulangForm">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']); ?>">
                <input type="hidden" name="tanggal" value="<?= htmlspecialchars($tanggal); ?>">
                <input type="hidden" name="kelas" value="<?= htmlspecialchars($kelas); ?>">

                <div class="d-flex flex-wrap align-items-end gap-3 mb-3">
                    <div>
                        <label class="form-label">Jam Pulang</label>
                        <input type="time" class="form-control time-input" name="jam_pulang" id="jam" value="<?= $jam_default; ?>" <?= $jam_max ? 'max="' . $jam_max . '"' : ''; ?> required>
                    </div>
                    <div class="d-flex flex-wrap gap-2 pb-1">
                        <?php foreach (['12:00', '13:00', '14:00', '15:00', '16:00'] as $c): if ($jam_max && $c > $jam_max) continue; ?>
                            <button type="button" class="btn btn-outline-primary chip" data-jam="<?= $c; ?>"><?= $c; ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="table-scroll">
                    <table class="table table-modern">
                        <thead>
                            <tr>
                                <th style="width:50px;"><input type="checkbox" class="form-check-input" id="checkAll" checked></th>
                                <th style="width:50px;">No</th>
                                <th>Nama Siswa</th>
                                <th>Kelas</th>
                                <th>Jam Masuk</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php $no = 1; foreach ($eligible as $e): ?>
                            <tr>
                                <td><input type="checkbox" class="form-check-input row-check" name="nik[]" value="<?= htmlspecialchars($e['nik']); ?>" checked></td>
                                <td><?= $no++; ?></td>
                                <td><?= htmlspecialchars($e['nama']); ?></td>
                                <td><?= htmlspecialchars($e['kelas_nama']); ?></td>
                                <td><?= date('H:i', strtotime($e['masuk'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="sticky-bar d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                    <div><strong id="selCount"><?= count($eligible); ?></strong> siswa dipilih</div>
                    <button type="submit" class="btn btn-modern success" id="btnSave"><i class="fas fa-save me-2"></i>Simpan Jam Pulang</button>
                </div>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const checks = () => [...document.querySelectorAll('.row-check')];
        function refresh() {
            const n = checks().filter(c => c.checked).length;
            const el = document.getElementById('selCount'); if (el) el.textContent = n;
            const all = document.getElementById('checkAll'); if (all) { all.checked = n === checks().length; all.indeterminate = n > 0 && n < checks().length; }
            const b = document.getElementById('btnSave'); if (b) b.disabled = n === 0;
        }
        const all = document.getElementById('checkAll');
        if (all) all.addEventListener('change', () => { checks().forEach(c => c.checked = all.checked); refresh(); });
        document.addEventListener('change', e => { if (e.target.classList.contains('row-check')) refresh(); });
        document.querySelectorAll('.chip').forEach(b => b.addEventListener('click', () => { document.getElementById('jam').value = b.dataset.jam; }));
        const form = document.getElementById('pulangForm');
        if (form) form.addEventListener('submit', e => {
            const n = checks().filter(c => c.checked).length;
            const jam = document.getElementById('jam').value;
            if (!jam) { e.preventDefault(); alert('Isi jam pulang.'); return; }
            if (!confirm('Simpan jam pulang ' + jam + ' untuk ' + n + ' siswa?\nJam pulang yang sudah tersimpan tidak akan ditimpa.')) e.preventDefault();
        });
        refresh();
    </script>
</body>
</html>
