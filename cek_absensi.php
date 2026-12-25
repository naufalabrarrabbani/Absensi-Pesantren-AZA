<?php
// Halaman publik: cek hasil absensi seorang siswa (per hari / minggu / bulan).
// Hanya menampilkan data minimum: nama, kelas, status, jam masuk/pulang.
error_reporting(0);
include 'include/koneksi.php';
include 'include/app.php';

$db = $GLOBALS["___mysqli_ston"];
mysqli_set_charset($db, 'utf8');

// ---- Endpoint JSON: pencarian nama siswa ----
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json; charset=utf-8');
    $q = trim($_GET['q'] ?? '');
    $kode = $_GET['kelas'] ?? '';
    $out = [];
    // Tanpa filter kelas minimal 3 huruf (mencegah daftar seluruh siswa ditarik sekaligus)
    $min = ($kode !== '') ? 1 : 3;
    if (mb_strlen($q) >= $min) {
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
        if ($kode !== '') {
            $st = mysqli_prepare($db, "SELECT kar.id, kar.nama, COALESCE(k.nama_kelas, kar.job_title) AS kelas
                                       FROM karyawan kar LEFT JOIN kelas k ON k.kode_kelas = kar.job_title
                                       WHERE kar.nama LIKE ? AND kar.job_title = ? ORDER BY kar.nama ASC LIMIT 10");
            mysqli_stmt_bind_param($st, 'ss', $like, $kode);
        } else {
            $st = mysqli_prepare($db, "SELECT kar.id, kar.nama, COALESCE(k.nama_kelas, kar.job_title) AS kelas
                                       FROM karyawan kar LEFT JOIN kelas k ON k.kode_kelas = kar.job_title
                                       WHERE kar.nama LIKE ? ORDER BY kar.nama ASC LIMIT 10");
            mysqli_stmt_bind_param($st, 's', $like);
        }
        mysqli_stmt_execute($st);
        $res = mysqli_stmt_get_result($st);
        while ($r = mysqli_fetch_assoc($res)) {
            $out[] = ['id' => (int)$r['id'], 'nama' => $r['nama'], 'kelas' => (string)$r['kelas']];
        }
    }
    echo json_encode($out, JSON_UNESCAPED_UNICODE);
    exit();
}

$HARI  = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$BULAN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
function tgl_indo($d, $BULAN) { $t = strtotime($d); return date('j', $t) . ' ' . $BULAN[(int)date('n', $t)] . ' ' . date('Y', $t); }
function jam($dt) {
    if (!$dt || $dt === '0' || strpos($dt, '0000-00-00') === 0) return '-';
    $t = strtotime($dt);
    return $t ? date('H:i', $t) : '-';
}

// ---- Daftar kelas ----
$kelas_list = [];
$kq = mysqli_query($db, "SELECT DISTINCT kar.job_title AS kode, COALESCE(k.nama_kelas, kar.job_title) AS nama
                         FROM karyawan kar LEFT JOIN kelas k ON k.kode_kelas = kar.job_title
                         WHERE kar.job_title IS NOT NULL AND kar.job_title <> '' ORDER BY nama ASC");
while ($r = mysqli_fetch_assoc($kq)) { $kelas_list[] = $r; }

// ---- Parameter ----
$kelas  = $_GET['kelas'] ?? '';
$siswa  = isset($_GET['siswa']) ? (int)$_GET['siswa'] : 0;
$mode   = in_array($_GET['mode'] ?? '', ['hari', 'minggu', 'bulan'], true) ? $_GET['mode'] : 'hari';
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
$bln    = (int)($_GET['bln'] ?? date('n'));
$thn    = (int)($_GET['thn'] ?? date('Y'));
$submitted = isset($_GET['cek']);

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || !checkdate((int)substr($tanggal, 5, 2), (int)substr($tanggal, 8, 2), (int)substr($tanggal, 0, 4))) {
    $tanggal = date('Y-m-d');
}
if ($bln < 1 || $bln > 12) $bln = (int)date('n');
if ($thn < 2020 || $thn > (int)date('Y') + 1) $thn = (int)date('Y');

$error = '';
$student = null;
$result = null;

if ($submitted) {
    if ($siswa <= 0) {
        $error = 'Cari dan pilih nama siswa dari daftar terlebih dahulu.';
    } else {
        if ($kelas !== '') {
            $st = mysqli_prepare($db, "SELECT nik, nama, job_title FROM karyawan WHERE id = ? AND job_title = ?");
            mysqli_stmt_bind_param($st, 'is', $siswa, $kelas);
        } else {
            $st = mysqli_prepare($db, "SELECT nik, nama, job_title FROM karyawan WHERE id = ?");
            mysqli_stmt_bind_param($st, 'i', $siswa);
        }
        mysqli_stmt_execute($st);
        $student = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
        if (!$student) {
            $error = 'Data siswa tidak ditemukan.';
        }
    }
}

if ($student) {
    // Periode
    if ($mode === 'hari') {
        $start = $end = $tanggal;
        $label = $HARI[(int)date('N', strtotime($tanggal)) - 1] . ', ' . tgl_indo($tanggal, $BULAN);
    } elseif ($mode === 'minggu') {
        $ts = strtotime($tanggal);
        $start = date('Y-m-d', strtotime('monday this week', $ts));
        $end = date('Y-m-d', strtotime('sunday this week', $ts));
        $label = tgl_indo($start, $BULAN) . ' - ' . tgl_indo($end, $BULAN);
    } else {
        $start = sprintf('%04d-%02d-01', $thn, $bln);
        $end = date('Y-m-t', strtotime($start));
        $label = $BULAN[$bln] . ' ' . $thn;
    }

    $st = mysqli_prepare($db, "SELECT tanggal, masuk, pulang, ijin, status_tidak_masuk FROM absensi WHERE nik = ? AND tanggal BETWEEN ? AND ? ORDER BY tanggal ASC");
    mysqli_stmt_bind_param($st, 'sss', $student['nik'], $start, $end);
    mysqli_stmt_execute($st);
    $rs = mysqli_stmt_get_result($st);
    $records = [];
    while ($r = mysqli_fetch_assoc($rs)) {
        $records[$r['tanggal']] = $r;   // 1 baris per hari; bila ganda, yang terakhir dipakai
    }

    $classify = function ($r) {
        if ($r['ijin']) return 'Izin';
        if ($r['masuk'] && !$r['status_tidak_masuk']) return 'Hadir';
        if ($r['status_tidak_masuk'] === 'izin') return 'Izin';
        if ($r['status_tidak_masuk'] === 'sakit') return 'Sakit';
        if ($r['status_tidak_masuk'] === 'alpha') return 'Alpha';
        return null;
    };

    $today = date('Y-m-d');
    $rows = [];
    $count = ['Hadir' => 0, 'Izin' => 0, 'Sakit' => 0, 'Alpha' => 0];
    $tanpa_data = 0;
    $limit = min($end, $today);
    for ($d = $start; $d <= $limit; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
        $dow = (int)date('N', strtotime($d));
        $rec = $records[$d] ?? null;
        $status = $rec ? $classify($rec) : null;
        if (!$rec && $dow > 5 && $mode !== 'hari') continue;   // lewati akhir pekan tanpa data
        if ($status) $count[$status]++;
        elseif ($dow <= 5) $tanpa_data++;
        $rows[] = [
            'tgl' => $d,
            'hari' => $HARI[$dow - 1],
            'status' => $status,
            'masuk' => $rec ? jam($rec['masuk']) : '-',
            'pulang' => $rec ? jam($rec['pulang']) : '-',
        ];
    }
    $total = array_sum($count);
    $pct = $total > 0 ? round($count['Hadir'] / $total * 100, 1) : 0;
    $future = ($start > $today);
    $result = compact('label', 'rows', 'count', 'tanpa_data', 'pct', 'total', 'future');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Absensi Siswa - <?= htmlspecialchars($app['nama_aplikasi']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="shortcut icon" href="images/icon/logogl.jpg">
    <style>
        * { box-sizing: border-box; }
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); font-family: 'Poppins', sans-serif; min-height: 100vh; margin: 0; padding: 20px; color: #1f2a44; }
        .wrap { max-width: 720px; margin: 0 auto; }
        .card { background: #fff; border-radius: 20px; padding: 28px; box-shadow: 0 15px 35px rgba(0,0,0,.15); margin-bottom: 20px; }
        .head { text-align: center; margin-bottom: 22px; }
        .head img { width: 64px; height: 64px; border-radius: 50%; margin-bottom: 8px; }
        .head h1 { font-size: 22px; margin: 0; font-weight: 600; }
        .head p { margin: 4px 0 0; color: #6b7690; font-size: 14px; }
        label { display: block; font-size: 13px; font-weight: 500; margin-bottom: 6px; color: #4a5568; }
        select, input[type=date], input[type=text] { width: 100%; padding: 12px 14px; border: 2px solid #e5e8f0; border-radius: 12px; font: inherit; font-size: 14px; background: #fff; }
        select:focus, input:focus { outline: none; border-color: #667eea; }
        .row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px; }
        .row.one { grid-template-columns: 1fr; }
        .seg { display: flex; gap: 8px; margin-bottom: 14px; }
        .seg input { display: none; }
        .seg label { flex: 1; text-align: center; padding: 11px 6px; border: 2px solid #e5e8f0; border-radius: 12px; cursor: pointer; margin: 0; font-weight: 500; }
        .seg input:checked + label { background: #667eea; border-color: #667eea; color: #fff; }
        .btn { width: 100%; padding: 14px; border: 0; border-radius: 12px; background: linear-gradient(135deg, #667eea, #764ba2); color: #fff; font: inherit; font-weight: 600; font-size: 15px; cursor: pointer; }
        .btn:hover { opacity: .93; }
        .back { display: inline-flex; gap: 8px; align-items: center; color: #fff; text-decoration: none; margin-bottom: 14px; font-size: 14px; }
        .alert { background: #fff3cd; border-left: 4px solid #ffb300; padding: 12px 14px; border-radius: 10px; margin-bottom: 16px; font-size: 14px; }
        .who { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 6px; margin-bottom: 4px; }
        .who h2 { margin: 0; font-size: 20px; }
        .badge-k { background: #eceafc; color: #4640de; border-radius: 20px; padding: 4px 12px; font-size: 13px; font-weight: 600; }
        .periode { color: #6b7690; font-size: 14px; margin-bottom: 16px; }
        .stats { display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px; margin-bottom: 18px; }
        .stat { border-radius: 14px; padding: 12px 6px; text-align: center; }
        .stat b { display: block; font-size: 22px; }
        .stat span { font-size: 12px; }
        .s-hadir { background: #e6f6ec; color: #1e8e4e; } .s-izin { background: #e3f0fd; color: #1769c2; }
        .s-sakit { background: #fff4e0; color: #c77700; } .s-alpha { background: #fde8e8; color: #c62828; }
        .s-pct { background: #eceafc; color: #4640de; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th { text-align: left; color: #6b7690; font-weight: 500; font-size: 12px; padding: 8px 6px; border-bottom: 2px solid #eef0f6; }
        td { padding: 10px 6px; border-bottom: 1px solid #f0f2f8; }
        .pill { padding: 3px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .p-hadir { background: #e6f6ec; color: #1e8e4e; } .p-izin { background: #e3f0fd; color: #1769c2; }
        .p-sakit { background: #fff4e0; color: #c77700; } .p-alpha { background: #fde8e8; color: #c62828; }
        .p-none { background: #f0f2f8; color: #8a93a8; }
        .big { text-align: center; padding: 10px 0; }
        .big .pill { font-size: 20px; padding: 8px 28px; }
        .times { display: flex; justify-content: center; gap: 40px; margin-top: 18px; }
        .times div { text-align: center; } .times small { color: #6b7690; display: block; }
        .times b { font-size: 22px; }
        .note { color: #8a93a8; font-size: 12px; margin-top: 12px; }
        .hidden { display: none; }
        .search-box { position: relative; }
        .suggest { position: absolute; left: 0; right: 0; top: 100%; margin-top: 4px; background: #fff; border: 2px solid #e5e8f0; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,.12); z-index: 10; max-height: 280px; overflow-y: auto; }
        .suggest .item { padding: 10px 14px; cursor: pointer; display: flex; justify-content: space-between; gap: 10px; font-size: 14px; }
        .suggest .item small { color: #6b7690; white-space: nowrap; }
        .suggest .item:hover, .suggest .item.active { background: #eceafc; }
        .suggest .empty { padding: 12px 14px; color: #8a93a8; font-size: 13px; }
        @media (max-width: 560px) { .row { grid-template-columns: 1fr; } .stats { grid-template-columns: repeat(3, 1fr); } }
    </style>
</head>
<body>
<div class="wrap">
    <a href="index.php" class="back"><i class="fas fa-arrow-left"></i> Kembali ke Home</a>

    <div class="card">
        <div class="head">
            <img src="images/logo smp.png" alt="Logo">
            <h1>Cek Absensi Siswa</h1>
            <p><?= htmlspecialchars($app['nama_aplikasi']); ?></p>
        </div>

        <?php if ($error): ?><div class="alert"><i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error); ?></div><?php endif; ?>

        <form method="get" id="cekForm">
            <input type="hidden" name="cek" value="1">
            <div class="row">
                <div>
                    <label for="kelas">Kelas <span style="color:#8a93a8;font-weight:400;">(opsional)</span></label>
                    <select name="kelas" id="kelas">
                        <option value="">-- Semua Kelas --</option>
                        <?php foreach ($kelas_list as $k): ?>
                            <option value="<?= htmlspecialchars($k['kode']); ?>" <?= $k['kode'] === $kelas ? 'selected' : ''; ?>><?= htmlspecialchars($k['nama']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="search-box">
                    <label for="cari">Nama Siswa</label>
                    <input type="text" id="cari" autocomplete="off" placeholder="Ketik nama siswa..." value="<?= $student ? htmlspecialchars($student['nama']) : ''; ?>">
                    <input type="hidden" name="siswa" id="siswa" value="<?= $student ? (int)$siswa : ''; ?>">
                    <div class="suggest hidden" id="suggest"></div>
                </div>
            </div>

            <label>Cek Absen</label>
            <div class="seg">
                <input type="radio" name="mode" id="m-hari" value="hari" <?= $mode === 'hari' ? 'checked' : ''; ?>><label for="m-hari">Per Hari</label>
                <input type="radio" name="mode" id="m-minggu" value="minggu" <?= $mode === 'minggu' ? 'checked' : ''; ?>><label for="m-minggu">Per Minggu</label>
                <input type="radio" name="mode" id="m-bulan" value="bulan" <?= $mode === 'bulan' ? 'checked' : ''; ?>><label for="m-bulan">Per Bulan</label>
            </div>

            <div class="row one" id="boxTanggal">
                <div>
                    <label for="tanggal" id="lblTanggal">Tanggal</label>
                    <input type="date" name="tanggal" id="tanggal" value="<?= htmlspecialchars($tanggal); ?>" max="<?= date('Y-m-d'); ?>">
                </div>
            </div>
            <div class="row" id="boxBulan">
                <div>
                    <label for="bln">Bulan</label>
                    <select name="bln" id="bln">
                        <?php for ($i = 1; $i <= 12; $i++): ?><option value="<?= $i; ?>" <?= $i === $bln ? 'selected' : ''; ?>><?= $BULAN[$i]; ?></option><?php endfor; ?>
                    </select>
                </div>
                <div>
                    <label for="thn">Tahun</label>
                    <select name="thn" id="thn">
                        <?php for ($y = (int)date('Y') + 1; $y >= 2024; $y--): ?><option value="<?= $y; ?>" <?= $y === $thn ? 'selected' : ''; ?>><?= $y; ?></option><?php endfor; ?>
                    </select>
                </div>
            </div>

            <button type="submit" class="btn"><i class="fas fa-search"></i> Cek Absensi</button>
        </form>
    </div>

    <?php if ($result): ?>
    <div class="card">
        <div class="who">
            <h2><?= htmlspecialchars($student['nama']); ?></h2>
            <span class="badge-k"><i class="fas fa-school"></i> <?php
                $kn = $student['job_title'];
                foreach ($kelas_list as $k) { if ($k['kode'] === $kn) { $kn = $k['nama']; break; } }
                echo htmlspecialchars($kn); ?></span>
        </div>
        <div class="periode"><i class="far fa-calendar"></i> <?= htmlspecialchars($result['label']); ?></div>

        <?php if ($result['future']): ?>
            <div class="alert">Periode ini belum dimulai, belum ada data absensi.</div>
        <?php elseif ($mode === 'hari'): $row = $result['rows'][0] ?? null; ?>
            <div class="big">
                <?php if ($row && $row['status']): ?>
                    <span class="pill p-<?= strtolower($row['status']); ?>"><?= $row['status']; ?></span>
                <?php else: ?>
                    <span class="pill p-none">Belum ada data absensi</span>
                <?php endif; ?>
            </div>
            <div class="times">
                <div><small>Jam Masuk</small><b><?= $row ? $row['masuk'] : '-'; ?></b></div>
                <div><small>Jam Pulang</small><b><?= $row ? $row['pulang'] : '-'; ?></b></div>
            </div>
        <?php else: ?>
            <div class="stats">
                <div class="stat s-hadir"><b><?= $result['count']['Hadir']; ?></b><span>Hadir</span></div>
                <div class="stat s-izin"><b><?= $result['count']['Izin']; ?></b><span>Izin</span></div>
                <div class="stat s-sakit"><b><?= $result['count']['Sakit']; ?></b><span>Sakit</span></div>
                <div class="stat s-alpha"><b><?= $result['count']['Alpha']; ?></b><span>Alpha</span></div>
                <div class="stat s-pct"><b><?= $result['pct']; ?>%</b><span>Kehadiran</span></div>
            </div>
            <table>
                <thead><tr><th>Tanggal</th><th>Hari</th><th>Status</th><th>Masuk</th><th>Pulang</th></tr></thead>
                <tbody>
                <?php foreach ($result['rows'] as $row): ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($row['tgl'])); ?></td>
                        <td><?= $row['hari']; ?></td>
                        <td><?php if ($row['status']): ?><span class="pill p-<?= strtolower($row['status']); ?>"><?= $row['status']; ?></span><?php else: ?><span class="pill p-none">Tidak ada data</span><?php endif; ?></td>
                        <td><?= $row['masuk']; ?></td>
                        <td><?= $row['pulang']; ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$result['rows']): ?><tr><td colspan="5" style="text-align:center;color:#8a93a8;">Belum ada data pada periode ini.</td></tr><?php endif; ?>
                </tbody>
            </table>
            <div class="note">Hari tanpa data (Senin-Jumat): <?= $result['tanpa_data']; ?> hari, tidak dihitung ke persentase. Persentase = Hadir / (Hadir + Izin + Sakit + Alpha).</div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<script>
    const kelasEl = document.getElementById('kelas');
    const cari = document.getElementById('cari');
    const siswaEl = document.getElementById('siswa');
    const box = document.getElementById('suggest');
    let timer = null, items = [], idx = -1, reqNo = 0;

    function esc(t) { const d = document.createElement('div'); d.textContent = t; return d.innerHTML; }
    function closeBox() { box.classList.add('hidden'); idx = -1; }
    function pilih(it) {
        cari.value = it.nama;
        siswaEl.value = it.id;
        closeBox();
    }
    function render(list, q) {
        items = list; idx = -1;
        if (!list.length) {
            box.innerHTML = '<div class="empty">Siswa tidak ditemukan</div>';
        } else {
            box.innerHTML = list.map((s, i) =>
                '<div class="item" data-i="' + i + '"><span>' + esc(s.nama) + '</span><small>' + esc(s.kelas) + '</small></div>').join('');
        }
        box.classList.remove('hidden');
    }
    function cariSiswa() {
        const q = cari.value.trim();
        const min = kelasEl.value ? 1 : 3;
        if (q.length < min) {
            box.innerHTML = '<div class="empty">Ketik minimal ' + min + ' huruf' + (kelasEl.value ? '' : ' atau pilih kelas dulu') + '</div>';
            box.classList.remove('hidden'); items = []; return;
        }
        const n = ++reqNo;
        fetch('cek_absensi.php?ajax=1&q=' + encodeURIComponent(q) + '&kelas=' + encodeURIComponent(kelasEl.value))
            .then(r => r.json())
            .then(list => { if (n === reqNo) render(list, q); })
            .catch(() => { box.innerHTML = '<div class="empty">Gagal mencari, coba lagi</div>'; box.classList.remove('hidden'); });
    }
    cari.addEventListener('input', () => {
        siswaEl.value = '';               // ketikan baru = pilihan sebelumnya dibatalkan
        clearTimeout(timer);
        timer = setTimeout(cariSiswa, 250);
    });
    cari.addEventListener('focus', () => { if (!siswaEl.value && (cari.value.trim() || kelasEl.value)) cariSiswa(); });
    cari.addEventListener('keydown', e => {
        const els = box.querySelectorAll('.item');
        if (e.key === 'ArrowDown' && els.length) { e.preventDefault(); idx = (idx + 1) % els.length; }
        else if (e.key === 'ArrowUp' && els.length) { e.preventDefault(); idx = (idx - 1 + els.length) % els.length; }
        else if (e.key === 'Enter' && idx >= 0 && items[idx]) { e.preventDefault(); pilih(items[idx]); return; }
        else if (e.key === 'Escape') { closeBox(); return; }
        else return;
        els.forEach((el, i) => el.classList.toggle('active', i === idx));
    });
    box.addEventListener('mousedown', e => {
        const el = e.target.closest('.item');
        if (el) { e.preventDefault(); pilih(items[+el.dataset.i]); }
    });
    document.addEventListener('click', e => { if (!e.target.closest('.search-box')) closeBox(); });
    kelasEl.addEventListener('change', () => { siswaEl.value = ''; cari.value = ''; closeBox(); cari.focus(); });
    document.getElementById('cekForm').addEventListener('submit', e => {
        if (!siswaEl.value) {
            e.preventDefault();
            cari.focus();
            cariSiswa();
            alert('Cari lalu pilih nama siswa dari daftar yang muncul.');
        }
    });

    function syncMode() {
        const mode = document.querySelector('input[name=mode]:checked').value;
        document.getElementById('boxTanggal').classList.toggle('hidden', mode === 'bulan');
        document.getElementById('boxBulan').classList.toggle('hidden', mode !== 'bulan');
        document.getElementById('lblTanggal').textContent = mode === 'minggu' ? 'Pilih tanggal (menampilkan minggu tanggal tsb, Senin-Minggu)' : 'Tanggal';
        document.getElementById('tanggal').disabled = (mode === 'bulan');
        document.getElementById('bln').disabled = (mode !== 'bulan');
        document.getElementById('thn').disabled = (mode !== 'bulan');
    }
    document.querySelectorAll('input[name=mode]').forEach(r => r.addEventListener('change', syncMode));
    syncMode();
</script>
</body>
</html>
