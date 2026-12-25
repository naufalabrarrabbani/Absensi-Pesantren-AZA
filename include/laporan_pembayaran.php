<?php
/**
 * Laporan Tunggakan Pembayaran: rekap per kelas + rincian per siswa.
 * Tagihan dihitung dari nominal jenis_pembayaran saat ini:
 *  - jenis bulanan  : satu tagihan per bulan dalam rentang bulan terpilih;
 *  - jenis lainnya  : satu tagihan per tahun (semua pembayaran di tahun itu dijumlah).
 * Dipakai dashboard guru (kelas walinya) dan admin (semua kelas).
 */

require_once __DIR__ . '/pembayaran_lib.php';

function lp_bulan_pendek($n)
{
    return mb_substr(pb_bulan($n), 0, 3);
}

/** "Jan–Mar, Mei, Jul" dari daftar bulan. */
function lp_ringkas_bulan($list)
{
    sort($list);
    $out = [];
    $i = 0;
    while ($i < count($list)) {
        $j = $i;
        while ($j + 1 < count($list) && $list[$j + 1] == $list[$j] + 1) {
            $j++;
        }
        $out[] = $j > $i ? lp_bulan_pendek($list[$i]) . '–' . lp_bulan_pendek($list[$j]) : lp_bulan_pendek($list[$i]);
        $i = $j + 1;
    }
    return implode(', ', $out);
}

/** Baca & validasi filter laporan dari GET. */
function lp_filter($jenisList)
{
    $tahun = (int) ($_GET['tahun'] ?? date('Y'));
    $tahun = ($tahun >= 2020 && $tahun <= 2100) ? $tahun : (int) date('Y');
    $b1 = max(1, min(12, (int) ($_GET['b1'] ?? 1)));
    $b2 = max(1, min(12, (int) ($_GET['b2'] ?? ($tahun == date('Y') ? date('n') : 12))));
    if ($b2 < $b1) {
        [$b1, $b2] = [$b2, $b1];
    }
    $ids = array_column($jenisList, 'id');
    $sel = array_values(array_intersect(array_map('intval', (array) ($_GET['j'] ?? [])), array_map('intval', $ids)));
    if (!$sel) {
        // Default: jenis bulanan pertama (SPP).
        foreach ($jenisList as $j) {
            if ($j['bulanan']) {
                $sel = [(int) $j['id']];
                break;
            }
        }
        if (!$sel && $ids) {
            $sel = [(int) $ids[0]];
        }
    }
    $jenisSel = array_values(array_filter($jenisList, fn($j) => in_array((int) $j['id'], $sel, true)));
    return [
        'tahun' => $tahun, 'b1' => $b1, 'b2' => $b2, 'jenis' => $jenisSel, 'ids' => $sel,
        'hanya_belum' => !empty($_GET['belum']),
    ];
}

/**
 * Pembayaran per nik -> jenis_id -> bulan -> [total, jml, lunas (ada baris ditandai LUNAS),
 * terakhir (status_bayar baris terbaru, bisa null), waktu (created_at terbaru)].
 */
function lp_bayar_map($c, $niks, $tahun, $ids)
{
    $map = [];
    if (!$niks || !$ids) {
        return $map;
    }
    $in1 = implode(',', array_fill(0, count($niks), '?'));
    $in2 = implode(',', array_fill(0, count($ids), '?'));
    $rows = pb_q($c, "SELECT nik, jenis_id, bulan, SUM(nominal) AS total, COUNT(*) AS jml,
                             MAX(status_bayar = 'LUNAS') AS lunas, MAX(created_at) AS waktu,
                             SUBSTRING_INDEX(GROUP_CONCAT(COALESCE(status_bayar, '-') ORDER BY created_at DESC, id DESC SEPARATOR ','), ',', 1) AS terakhir
                      FROM pembayaran
                      WHERE tahun = ? AND nik IN ($in1) AND jenis_id IN ($in2)
                      GROUP BY nik, jenis_id, bulan",
        'i' . str_repeat('s', count($niks)) . str_repeat('i', count($ids)), $tahun, ...array_merge($niks, $ids)) ?: [];
    foreach ($rows as $r) {
        $map[$r['nik']][(int) $r['jenis_id']][(int) $r['bulan']] = [
            'total' => (int) $r['total'], 'jml' => (int) $r['jml'], 'lunas' => (int) $r['lunas'] === 1,
            'terakhir' => pb_status_norm($r['terakhir']), 'waktu' => (string) $r['waktu'],
        ];
    }
    return $map;
}

/** Gabungkan beberapa entri peta (mis. semua bulan untuk jenis non-bulanan). */
function lp_gabung($list)
{
    $g = ['total' => 0, 'jml' => 0, 'lunas' => false, 'terakhir' => null, 'waktu' => ''];
    foreach ($list as $x) {
        $g['total'] += $x['total'];
        $g['jml'] += $x['jml'];
        $g['lunas'] = $g['lunas'] || $x['lunas'];
        if ($x['waktu'] >= $g['waktu']) {
            $g['waktu'] = $x['waktu'];
            $g['terakhir'] = $x['terakhir'];
        }
    }
    return $g;
}

/**
 * Hitung tagihan satu siswa dari peta pembayarannya.
 * Bulan / jenis yang ditandai LUNAS saat input dianggap lunas (kurang 0);
 * "dibayar" tetap jumlah yang benar-benar dibayar.
 */
function lp_hitung($bayar, $f)
{
    $items = [];
    $tot = ['tagihan' => 0, 'dibayar' => 0, 'kurang' => 0, 'jml' => 0, 'status_terakhir' => null];
    $waktuAkhir = '';
    $tunggak = [];
    $catat = function ($g) use (&$tot, &$waktuAkhir) {
        $tot['jml'] += $g['jml'];
        if ($g['jml'] > 0 && $g['waktu'] >= $waktuAkhir) {
            $waktuAkhir = $g['waktu'];
            $tot['status_terakhir'] = $g['terakhir'];
        }
    };
    foreach ($f['jenis'] as $j) {
        $jid = (int) $j['id'];
        $nom = (int) $j['nominal'];
        $per = $bayar[$jid] ?? [];
        if ($j['bulanan']) {
            $bulan = [];
            $belum = [];
            for ($m = $f['b1']; $m <= $f['b2']; $m++) {
                $g = lp_gabung(isset($per[$m]) ? [$per[$m]] : []);
                $d = $g['total'];
                $st = pb_status($d, $nom, $g['lunas']);
                $bulan[$m] = ['dibayar' => $d, 'status' => $st, 'status_terakhir' => $g['terakhir'], 'jml' => $g['jml']];
                $catat($g);
                $tot['tagihan'] += $nom;
                $tot['dibayar'] += min($d, $nom ?: $d);
                if ($st !== 'lunas') {
                    $belum[] = $m;
                    $tot['kurang'] += max(0, $nom - $d);
                }
            }
            $items[] = ['jenis' => $j, 'bulanan' => true, 'bulan' => $bulan, 'belum' => $belum];
            if ($belum) {
                $tunggak[] = $j['nama'] . ' ' . lp_ringkas_bulan($belum);
            }
        } else {
            $g = lp_gabung($per);
            $d = $g['total'];
            $st = pb_status($d, $nom, $g['lunas']);
            $catat($g);
            $tot['tagihan'] += $nom;
            $tot['dibayar'] += min($d, $nom ?: $d);
            if ($st !== 'lunas') {
                $tot['kurang'] += max(0, $nom - $d);
            }
            $items[] = ['jenis' => $j, 'bulanan' => false, 'dibayar' => $d, 'status' => $st, 'status_terakhir' => $g['terakhir'], 'jml' => $g['jml']];
            if ($st !== 'lunas') {
                $tunggak[] = $j['nama'] . ($st === 'sebagian' ? ' (kurang ' . pb_rp($nom - $d) . ')' : '');
            }
        }
    }
    $tot['status'] = $tot['kurang'] <= 0 ? 'lunas' : ($tot['dibayar'] > 0 ? 'sebagian' : 'belum');
    return ['items' => $items, 'tot' => $tot, 'tunggak' => $tunggak];
}

/** Rekap semua siswa satu kelas. */
function lp_rekap_kelas($c, $kode, $f)
{
    $siswa = pb_q($c, "SELECT nik, nama FROM karyawan WHERE job_title = ? ORDER BY nama", 's', $kode) ?: [];
    $map = lp_bayar_map($c, array_column($siswa, 'nik'), $f['tahun'], $f['ids']);
    $rows = [];
    foreach ($siswa as $s) {
        $rows[] = $s + lp_hitung($map[$s['nik']] ?? [], $f);
    }
    return $rows;
}

/** Rincian satu siswa (null bila tidak ditemukan / bukan kelas yang diizinkan). */
function lp_detail_siswa($c, $nik, $kelasBoleh, $f)
{
    $s = pb_q($c, "SELECT k.nik, k.nama, k.job_title AS kode_kelas, kl.nama_kelas, kl.wali_kelas
                   FROM karyawan k LEFT JOIN kelas kl ON kl.kode_kelas = k.job_title WHERE k.nik = ?", 's', $nik);
    if (!$s || !in_array($s[0]['kode_kelas'], $kelasBoleh, true)) {
        return null;
    }
    $s = $s[0];
    $map = lp_bayar_map($c, [$nik], $f['tahun'], $f['ids']);
    $s += lp_hitung($map[$nik] ?? [], $f);
    $s['riwayat'] = pb_q($c, "SELECT p.*, j.nama AS jenis FROM pembayaran p JOIN jenis_pembayaran j ON j.id = p.jenis_id
                              WHERE p.nik = ? AND p.tahun = ? ORDER BY p.bulan, p.created_at", 'si', $nik, $f['tahun']) ?: [];
    return $s;
}

/* ===================== TAMPILAN ===================== */

function lp_css()
{
    ?>
    <style>
        .lp-jenis .btn { font-size:13px; padding:4px 10px; border-radius:20px; }
        .lp-tunggak { font-size:12px; color:#842029; }
        .lp-month { display:grid; grid-template-columns:repeat(auto-fill,minmax(92px,1fr)); gap:8px; }
        .lp-month div { border-radius:10px; padding:8px; text-align:center; font-size:12px; border:1px solid #eee; }
        .lp-month .lunas { background:#d1e7dd; border-color:#badbcc; }
        .lp-month .sebagian { background:#ffe5d0; border-color:#fdcfa9; }
        .lp-month .belum { background:#f8d7da; border-color:#f1aeb5; }
        .lp-month b { display:block; font-size:13px; }
        .lp-sum { display:flex; flex-wrap:wrap; gap:10px; }
        .lp-sum div { flex:1 1 140px; background:#f8f9fa; border-radius:10px; padding:10px 14px; }
        .lp-sum small { color:#6c757d; display:block; }
        .lp-sum b { font-size:18px; }
        .lp-ttd { display:none; }
        .lp-print-head { display:none; }
        @media print {
            @page { size: A4 portrait; margin: 14mm; }
            body { background:#fff !important; }
            .sidebar, .page-header, .nav-pills, .no-print, .topbar, .hello, .pb-filter, .alert, .btn, .lp-jenis { display:none !important; }
            .main-content { margin:0 !important; padding:0 !important; }
            .main { margin-top:0 !important; }
            .container { max-width:100% !important; }
            .pb-card { box-shadow:none !important; border:1px solid #ddd; break-inside:avoid; }
            .lp-ttd, .lp-print-head { display:block; }
            .pb-badge { border:1px solid #999; }
            a { text-decoration:none; color:#000; }
        }
    </style>
    <?php
}

/**
 * Form filter laporan. $kelasList = kelas yang boleh dipilih.
 * $hidden = parameter tetap (mis. tab=laporan).
 */
function lp_render_filter($jenisList, $kelasList, $kode, $f, $hidden)
{
    ?>
    <form method="get" class="pb-card pb-filter">
        <?php foreach ($hidden as $k => $v) { ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php } ?>
        <div class="row g-2 align-items-end">
            <?php if (count($kelasList) > 1) { ?>
            <div class="col-6 col-md-3">
                <label class="form-label small mb-1">Kelas</label>
                <select name="kelas" class="form-select">
                    <?php foreach ($kelasList as $k) { ?>
                        <option value="<?= e($k['kode_kelas']) ?>" <?= $k['kode_kelas'] === $kode ? 'selected' : '' ?>><?= e($k['nama_kelas']) ?></option>
                    <?php } ?>
                </select>
            </div>
            <?php } else { ?>
                <input type="hidden" name="kelas" value="<?= e($kode) ?>">
            <?php } ?>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">Tahun</label>
                <input type="number" name="tahun" class="form-control" value="<?= $f['tahun'] ?>" min="2020" max="2100">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">Dari bulan</label>
                <select name="b1" class="form-select">
                    <?php foreach (pb_bulan() as $n => $b) { ?><option value="<?= $n ?>" <?= $n == $f['b1'] ? 'selected' : '' ?>><?= $b ?></option><?php } ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">Sampai bulan</label>
                <select name="b2" class="form-select">
                    <?php foreach (pb_bulan() as $n => $b) { ?><option value="<?= $n ?>" <?= $n == $f['b2'] ? 'selected' : '' ?>><?= $b ?></option><?php } ?>
                </select>
            </div>
            <div class="col-12 col-md-3">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="belum" value="1" id="lp_belum" <?= $f['hanya_belum'] ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="lp_belum">Hanya yang belum lunas</label>
                </div>
            </div>
        </div>
        <div class="mt-3">
            <label class="form-label small mb-1">Jenis pembayaran yang ditagihkan</label>
            <div class="d-flex flex-wrap gap-2 lp-jenis">
                <?php foreach ($jenisList as $j) { $id = 'lpj' . $j['id']; ?>
                    <input type="checkbox" class="btn-check" name="j[]" value="<?= $j['id'] ?>" id="<?= $id ?>" <?= in_array((int) $j['id'], $f['ids'], true) ? 'checked' : '' ?>>
                    <label class="btn btn-outline-primary" for="<?= $id ?>"><?= e($j['nama']) ?> <small>(<?= pb_rp($j['nominal']) ?><?= $j['bulanan'] ? '/bln' : '' ?>)</small></label>
                <?php } ?>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 mt-3">
            <button class="btn btn-primary"><i class="fas fa-filter"></i> Tampilkan Laporan</button>
            <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="fas fa-print"></i> Cetak / PDF</button>
        </div>
        <small class="text-muted d-block mt-2">
            <i class="fas fa-info-circle"></i> Jenis bulanan ditagih tiap bulan <?= lp_bulan_pendek($f['b1']) ?>–<?= lp_bulan_pendek($f['b2']) ?> <?= $f['tahun'] ?>;
            jenis lainnya ditagih sekali dalam tahun <?= $f['tahun'] ?>. Centang hanya jenis yang memang berlaku untuk kelas ini.
        </small>
    </form>
    <?php
}

function lp_periode_label($f)
{
    return pb_bulan($f['b1']) . ($f['b1'] != $f['b2'] ? ' – ' . pb_bulan($f['b2']) : '') . ' ' . $f['tahun'];
}

/** Rekap kelas. $detailUrl = fungsi(nik) -> URL rincian siswa. */
function lp_render_rekap($rows, $kelas, $f, $detailUrl)
{
    $s = ['siswa' => count($rows), 'lunas' => 0, 'tunggak' => 0, 'kurang' => 0, 'dibayar' => 0];
    foreach ($rows as $r) {
        $r['tot']['kurang'] > 0 ? $s['tunggak']++ : $s['lunas']++;
        $s['kurang'] += $r['tot']['kurang'];
        $s['dibayar'] += $r['tot']['dibayar'];
    }
    $tampil = $f['hanya_belum'] ? array_values(array_filter($rows, fn($r) => $r['tot']['kurang'] > 0)) : $rows;
    ?>
    <div class="lp-print-head mb-2">
        <div class="small text-muted"><?= PB_JUDUL ?></div>
        <h5 class="mb-0">Laporan Tunggakan Pembayaran Siswa</h5>
        <div>Kelas <?= e($kelas['nama_kelas']) ?> &middot; Periode <?= e(lp_periode_label($f)) ?> &middot; Jenis: <?= e(implode(', ', array_column($f['jenis'], 'nama'))) ?></div>
    </div>
    <div class="pb-stats">
        <div class="pb-stat"><div class="lbl">Jumlah Siswa</div><div class="val"><?= $s['siswa'] ?></div></div>
        <div class="pb-stat ok"><div class="lbl">Lunas Semua</div><div class="val"><?= $s['lunas'] ?></div></div>
        <div class="pb-stat no"><div class="lbl">Ada Tunggakan</div><div class="val"><?= $s['tunggak'] ?></div></div>
        <div class="pb-stat"><div class="lbl">Sudah Dibayar</div><div class="val" style="font-size:18px"><?= pb_rp($s['dibayar']) ?></div></div>
        <div class="pb-stat no"><div class="lbl">Total Tunggakan</div><div class="val" style="font-size:18px"><?= pb_rp($s['kurang']) ?></div></div>
    </div>
    <div class="pb-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <h6 class="mb-0"><i class="fas fa-file-invoice-dollar me-1"></i> Rekap Tunggakan &middot; <?= e($kelas['nama_kelas']) ?> &middot; <?= e(lp_periode_label($f)) ?></h6>
            <div class="pb-cari no-print">
                <i class="fas fa-search"></i>
                <input type="search" class="form-control form-control-sm" data-pbcari placeholder="Cari nama / NISN siswa..." autocomplete="off">
            </div>
        </div>
        <?php if (!$tampil) { ?>
            <p class="text-muted mb-0"><?= $rows ? 'Semua siswa sudah lunas untuk jenis & periode ini. 🎉' : 'Belum ada siswa di kelas ini.' ?></p>
        <?php } else { ?>
        <div class="table-responsive">
            <table class="table pb-table mb-0">
                <thead><tr><th>#</th><th>Nama Siswa</th><th>Tagihan</th><th>Dibayar</th><th>Kurang</th><th>Status</th><th>Rincian Belum Dibayar</th><th class="no-print"></th></tr></thead>
                <tbody>
                <?php foreach ($tampil as $i => $r) { $t = $r['tot']; ?>
                    <tr data-cari="<?= e(mb_strtolower($r['nama'] . ' ' . $r['nik'])) ?>">
                        <td data-l="No"><?= $i + 1 ?></td>
                        <td data-l="Nama"><strong><?= e($r['nama']) ?></strong><br><small class="text-muted"><?= e($r['nik']) ?></small></td>
                        <td data-l="Tagihan"><?= pb_rp($t['tagihan']) ?></td>
                        <td data-l="Dibayar"><?= pb_rp($t['dibayar']) ?></td>
                        <td data-l="Kurang"><strong class="<?= $t['kurang'] > 0 ? 'text-danger' : 'text-success' ?>"><?= pb_rp($t['kurang']) ?></strong></td>
                        <td data-l="Status"><span class="pb-badge <?= $t['status'] ?>"><?= e(pb_status_label($t)) ?></span></td>
                        <td data-l="Rincian"><span class="lp-tunggak pb-r"><?= $r['tunggak'] ? e(implode('; ', $r['tunggak'])) : '<span class="text-success">-</span>' ?></span></td>
                        <td class="text-end no-print"><a class="btn btn-sm btn-outline-primary" href="<?= e($detailUrl($r['nik'])) ?>"><i class="fas fa-search"></i> Rincian</a></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
            <p class="text-muted small text-center my-3 d-none" data-pbkosong>Tidak ada siswa yang cocok dengan pencarian.</p>
        </div>
        <?php } ?>
    </div>
    <?php
}

/** Rincian satu siswa. */
function lp_render_detail($s, $f, $backUrl, $waliNama = '')
{
    $t = $s['tot'];
    ?>
    <div class="no-print mb-3"><a href="<?= e($backUrl) ?>" class="btn btn-sm btn-light"><i class="fas fa-arrow-left"></i> Kembali ke rekap kelas</a></div>
    <div class="pb-card">
        <div class="d-flex flex-wrap justify-content-between gap-2">
            <div>
                <div class="lp-print-head"><div class="small text-muted"><?= PB_JUDUL ?></div><h5 class="mb-1">Laporan Pembayaran Siswa</h5></div>
                <h5 class="mb-0"><?= e($s['nama']) ?></h5>
                <small class="text-muted">NISN <?= e($s['nik']) ?> &middot; Kelas <?= e($s['nama_kelas'] ?: $s['kode_kelas']) ?><?= $s['wali_kelas'] ? ' &middot; Wali: ' . e($s['wali_kelas']) : '' ?></small><br>
                <small class="text-muted">Periode <?= e(lp_periode_label($f)) ?></small>
            </div>
            <div><span class="pb-badge <?= $t['status'] ?>" style="font-size:14px"><?= $t['kurang'] > 0 ? 'Ada tunggakan' : 'Lunas semua' ?></span></div>
        </div>
        <div class="lp-sum mt-3">
            <div><small>Total Tagihan</small><b><?= pb_rp($t['tagihan']) ?></b></div>
            <div><small>Sudah Dibayar</small><b class="text-success"><?= pb_rp($t['dibayar']) ?></b></div>
            <div><small>Belum Dibayar</small><b class="text-danger"><?= pb_rp($t['kurang']) ?></b></div>
        </div>
    </div>

    <div class="pb-card">
        <h6><i class="fas fa-list-check me-1"></i> Rincian per Jenis Pembayaran</h6>
        <?php foreach ($s['items'] as $it) { $j = $it['jenis']; ?>
            <div class="mb-3 pb-2 border-bottom">
                <?php if ($it['bulanan']) {
                    $lunasN = count($it['bulan']) - count($it['belum']); ?>
                    <div class="d-flex justify-content-between flex-wrap mb-2">
                        <strong><?= e($j['nama']) ?> <small class="text-muted">(<?= pb_rp($j['nominal']) ?>/bulan)</small></strong>
                        <small><?= $lunasN ?>/<?= count($it['bulan']) ?> bulan lunas</small>
                    </div>
                    <div class="lp-month">
                        <?php foreach ($it['bulan'] as $m => $b) { ?>
                            <div class="<?= $b['status'] ?>">
                                <b><?= lp_bulan_pendek($m) ?></b>
                                <?= $b['dibayar'] > 0 ? pb_rp($b['dibayar']) : 'Belum' ?>
                                <?= $b['status'] === 'sebagian' ? '<small class="d-block">' . e(pb_status_label($b)) . '</small>' : '' ?>
                            </div>
                        <?php } ?>
                    </div>
                    <?php if ($it['belum']) { ?><div class="lp-tunggak mt-2">Belum lunas: <?= e(lp_ringkas_bulan($it['belum'])) ?></div><?php } ?>
                <?php } else { ?>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div><strong><?= e($j['nama']) ?></strong> <small class="text-muted">(tagihan <?= pb_rp($j['nominal']) ?>)</small><br>
                            <small>Dibayar <?= pb_rp($it['dibayar']) ?><?= $it['status'] !== 'lunas' ? ' &middot; <span class="text-danger">kurang ' . pb_rp(max(0, $j['nominal'] - $it['dibayar'])) . '</span>' : '' ?></small></div>
                        <span class="pb-badge <?= $it['status'] ?>"><?= e(pb_status_label($it)) ?></span>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>
    </div>

    <div class="pb-card">
        <h6><i class="fas fa-receipt me-1"></i> Transaksi Tahun <?= $f['tahun'] ?> <small class="text-muted">(semua jenis)</small></h6>
        <?php if (!$s['riwayat']) { ?>
            <p class="text-muted mb-0">Belum ada transaksi.</p>
        <?php } else { ?>
        <div class="table-responsive">
            <table class="table pb-table table-sm mb-0">
                <thead><tr><th>Tanggal Input</th><th>Pembayaran</th><th>Bulan</th><th>Metode</th><th>Nominal</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($s['riwayat'] as $r) { ?>
                    <tr>
                        <td data-l="Tanggal"><?= date('d/m/Y', strtotime($r['created_at'])) ?></td>
                        <td data-l="Pembayaran"><?= e($r['jenis']) ?></td>
                        <td data-l="Bulan"><?= pb_bulan($r['bulan']) ?></td>
                        <td data-l="Metode"><?= e($r['metode']) ?></td>
                        <td data-l="Nominal"><strong><?= pb_rp($r['nominal']) ?></strong></td>
                        <td data-l="Status"><?= pb_badge_bayar($r['status_bayar'] ?? null) ?></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?php } ?>
    </div>

    <div class="lp-ttd mt-4" style="text-align:right">
        <div><?= date('d') . ' ' . pb_bulan(date('n')) . ' ' . date('Y') ?></div>
        <div>Wali Kelas,</div>
        <div style="height:60px"></div>
        <div><strong><?= e($waliNama ?: $s['wali_kelas']) ?></strong></div>
    </div>
    <?php
}
