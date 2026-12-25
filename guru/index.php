<?php
include '../include/koneksi.php';
require_once '../include/auth.php';
require_once '../include/pembayaran_lib.php';
require_once '../include/pembayaran_view.php';
require_once '../include/laporan_pembayaran.php';
error_reporting(0);

require_guru('../');
$c = $GLOBALS["___mysqli_ston"];
ensure_schema($c);

$nip = $_SESSION['guru_nip'];
// Akun yang dinonaktifkan/dihapus admin langsung kehilangan akses.
$cek = pb_q($c, "SELECT nama FROM guru WHERE nip=? AND password IS NOT NULL AND password <> ''", 's', $nip);
if (!$cek) {
    $_SESSION = [];
    session_destroy();
    header('Location: ../login_guru.php');
    exit();
}
$nama = $cek[0]['nama'];
$_SESSION['guru_nama'] = $nama;
$app = mysqli_fetch_assoc(mysqli_query($c, "SELECT * FROM aplikasi"));

// RBAC: guru hanya mengakses kelas yang ia walikan.
$kelasSaya = pb_guru_kelas($c, $nip);
$kodeSaya = array_column($kelasSaya, 'kode_kelas');

$hasil = pb_handle_post($c, $kodeSaya, 'guru', $nip, $nama);
if ($hasil !== null) {
    $_SESSION['pb_flash'] = $hasil;
    header('Location: ' . pb_redirect_url($hasil));
    exit();
}

$jenisList = pb_jenis_list($c);
[$jenis, $bulan, $tahun] = pb_filter($c, $jenisList);

$kode = $_GET['kelas'] ?? ($kodeSaya[0] ?? '');
if (!in_array($kode, $kodeSaya, true)) {
    $kode = $kodeSaya[0] ?? '';
}
$kelasAktif = null;
foreach ($kelasSaya as $k) {
    if ($k['kode_kelas'] === $kode) {
        $kelasAktif = $k;
    }
}

$tab = ($_GET['tab'] ?? '') === 'laporan' ? 'laporan' : 'bayar';
if ($tab === 'laporan' && $kelasAktif) {
    $lf = lp_filter($jenisList);
    $lpNik = (string) ($_GET['nik'] ?? '');
    $lpDetail = $lpNik !== '' ? lp_detail_siswa($c, $lpNik, $kodeSaya, $lf) : null;
    $lpRows = $lpDetail ? [] : lp_rekap_kelas($c, $kode, $lf);
    $lpBase = $_GET;
    unset($lpBase['nik']);
}

$rows = ($kelasAktif && $jenis) ? pb_kelas_status($c, $kode, $jenis, $bulan, $tahun) : [];
$riwayat = $kelasAktif ? pb_riwayat($c, [$kode], 0, $bulan, $tahun, 100) : [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Wali Kelas - <?= PB_JUDUL ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family:'Poppins',sans-serif; background:#f4f6fb; }
        .topbar { background:linear-gradient(135deg,#667eea 0%,#764ba2 100%); color:#fff; padding:16px 0 56px; }
        .topbar .brand { display:flex; align-items:center; gap:10px; font-weight:600; }
        .topbar .brand img { width:38px; height:38px; border-radius:50%; background:#fff; }
        .main { margin-top:-40px; }
        .hello { background:#fff; border-radius:14px; padding:16px; box-shadow:0 2px 10px rgba(0,0,0,.05); margin-bottom:18px; }
    </style>
    <?php pb_css(); lp_css(); ?>
</head>
<body>
<div class="topbar">
    <div class="container d-flex justify-content-between align-items-center">
        <div class="brand">
            <img src="../images/logo smp.png" alt="Logo">
            <span><?= PB_JUDUL ?></span>
        </div>
        <a href="../controllers/logout.php" class="btn btn-sm btn-light"><i class="fas fa-sign-out-alt"></i> Keluar</a>
    </div>
</div>

<div class="container main pb-5">
    <div class="hello">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <div class="text-muted small">Assalamu'alaikum,</div>
                <h5 class="mb-0"><?= e($nama) ?></h5>
                <small class="text-muted">NIP <?= e($nip) ?><?= $kelasAktif ? ' &middot; Wali Kelas ' . e($kelasAktif['nama_kelas']) : '' ?></small>
            </div>
            <span class="badge bg-primary-subtle text-primary-emphasis"><i class="fas fa-money-bill-wave"></i> Pembayaran Siswa</span>
        </div>
    </div>

    <?php pb_flash(); ?>

    <?php if ($kelasSaya) { ?>
    <ul class="nav nav-pills mb-3 no-print">
        <li class="nav-item"><a class="nav-link <?= $tab === 'bayar' ? 'active' : '' ?>" href="index.php"><i class="fas fa-money-bill-wave me-1"></i> Input Pembayaran</a></li>
        <li class="nav-item"><a class="nav-link <?= $tab === 'laporan' ? 'active' : '' ?>" href="index.php?tab=laporan<?= $kode ? '&kelas=' . urlencode($kode) : '' ?>"><i class="fas fa-file-invoice-dollar me-1"></i> Laporan Tunggakan</a></li>
    </ul>
    <?php } ?>

    <?php if (!$kelasSaya) { ?>
        <div class="alert alert-warning">
            <i class="fas fa-info-circle"></i> Anda belum ditetapkan sebagai wali kelas mana pun.
            Hubungi admin untuk mengatur wali kelas di menu <strong>Master Data &rsaquo; Kelas</strong>.
        </div>
    <?php } elseif (!$jenis) { ?>
        <div class="alert alert-warning">Belum ada jenis pembayaran aktif. Hubungi admin.</div>
    <?php } elseif ($tab === 'laporan') {
        if ($lpNik !== '' && !$lpDetail) {
            echo '<div class="alert alert-danger">Siswa tidak ditemukan di kelas Anda.</div>';
        } elseif ($lpDetail) {
            lp_render_detail($lpDetail, $lf, 'index.php?' . http_build_query($lpBase), $nama);
        } else {
            lp_render_filter($jenisList, $kelasSaya, $kode, $lf, ['tab' => 'laporan']);
            lp_render_rekap($lpRows, $kelasAktif, $lf, fn($n) => 'index.php?' . http_build_query($lpBase + ['nik' => $n]));
        }
    } else { ?>

    <form method="get" class="pb-card pb-filter">
        <div class="row g-2 align-items-end">
            <?php if (count($kelasSaya) > 1) { ?>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">Kelas</label>
                <select name="kelas" class="form-select">
                    <?php foreach ($kelasSaya as $k) { ?>
                        <option value="<?= e($k['kode_kelas']) ?>" <?= $k['kode_kelas'] === $kode ? 'selected' : '' ?>><?= e($k['nama_kelas']) ?></option>
                    <?php } ?>
                </select>
            </div>
            <?php } ?>
            <div class="col-12 col-md-4">
                <label class="form-label small mb-1">Pembayaran</label>
                <select name="jenis" class="form-select">
                    <?php foreach ($jenisList as $j) { ?>
                        <option value="<?= $j['id'] ?>" <?= $j['id'] == $jenis['id'] ? 'selected' : '' ?>><?= e($j['nama']) ?> - <?= pb_rp($j['nominal']) ?><?= $j['bulanan'] ? ' / bulan' : '' ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">Bulan</label>
                <select name="bulan" class="form-select">
                    <?php foreach (pb_bulan() as $n => $b) { ?>
                        <option value="<?= $n ?>" <?= $n == $bulan ? 'selected' : '' ?>><?= $b ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">Tahun</label>
                <input type="number" name="tahun" class="form-control" value="<?= $tahun ?>" min="2020" max="2100">
            </div>
            <div class="col-12 col-md-2 d-grid">
                <button class="btn btn-primary"><i class="fas fa-filter"></i> Tampilkan</button>
            </div>
        </div>
        <?php if (!$jenis['bulanan']) { ?>
            <small class="text-muted d-block mt-2"><i class="fas fa-info-circle"></i> <?= e($jenis['nama']) ?> bukan tagihan bulanan: status dihitung dari semua pembayaran di tahun <?= $tahun ?>.</small>
        <?php } ?>
    </form>

    <?php
    pb_render_stats(pb_ringkas($rows));
    pb_render_siswa($rows, $jenis, $bulan, $tahun, $kelasAktif['nama_kelas']);
    pb_render_riwayat($riwayat, 'guru', $nip, false, $jenis, $bulan, $tahun);
    pb_render_modal($jenisList, $jenis, $bulan, $tahun);
    } ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php pb_js(); ?>
</body>
</html>
