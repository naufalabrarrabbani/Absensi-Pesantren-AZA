<?php
/**
 * Potongan tampilan bersama: kartu ringkasan, tabel status siswa,
 * modal input pembayaran, dan riwayat. Butuh Bootstrap 5 + Font Awesome.
 */

function pb_css()
{
    ?>
    <style>
        .pb-stats { display:grid; grid-template-columns:repeat(auto-fit,minmax(140px,1fr)); gap:12px; margin-bottom:18px; }
        .pb-stat { background:#fff; border-radius:14px; padding:14px 16px; box-shadow:0 2px 10px rgba(0,0,0,.05); }
        .pb-stat .lbl { font-size:12px; color:#6c757d; }
        .pb-stat .val { font-size:22px; font-weight:700; }
        .pb-stat.ok .val { color:#198754; } .pb-stat.part .val { color:#fd7e14; } .pb-stat.no .val { color:#dc3545; }
        .pb-card { background:#fff; border-radius:14px; box-shadow:0 2px 10px rgba(0,0,0,.05); padding:16px; margin-bottom:18px; }
        .pb-card h6 { font-weight:600; margin-bottom:12px; }
        .pb-badge { font-size:12px; padding:4px 10px; border-radius:20px; font-weight:600; white-space:nowrap; }
        .pb-badge.lunas { background:#d1e7dd; color:#0f5132; }
        .pb-badge.sebagian { background:#ffe5d0; color:#984c0c; }
        .pb-badge.belum { background:#f8d7da; color:#842029; }
        .pb-badge.kecil { font-size:11px; padding:2px 8px; }
        .pb-table td, .pb-table th { vertical-align:middle; font-size:14px; }
        .pb-filter .form-select, .pb-filter .form-control { font-size:14px; }
        .pb-cari { position:relative; flex:1 1 220px; max-width:320px; }
        .pb-cari i { position:absolute; left:11px; top:50%; transform:translateY(-50%); color:#9aa0ac; font-size:13px; }
        .pb-cari input { padding-left:32px !important; border-radius:20px !important; }
        @media (max-width:576px){ .pb-cari { max-width:none; flex-basis:100%; } }
        .pb-table tr.pb-hl td { background:#fff8db; transition:background 1s; }
        @media (max-width:576px){
            .pb-table thead { display:none; }
            .pb-table tr { display:block; border-bottom:1px solid #eee; padding:8px 0; }
            .pb-table td { display:flex; justify-content:space-between; border:0; padding:3px 4px; }
            .pb-table td[data-l]::before { content:attr(data-l); color:#6c757d; font-size:12px; margin-right:8px; }
            .pb-table td > span.pb-r { text-align:right; }
            .pb-siswa td[data-l="No"], .pb-siswa td[data-l="NISN"] { display:none; }
            .pb-siswa td[data-l="Nama"]::before, .pb-siswa td[data-l="Status"]::before { content:none; }
            .pb-siswa tr[data-status] { display:grid !important; grid-template-columns:1fr auto; align-items:center; }
            .pb-siswa tr[data-status][style*="none"] { display:none !important; }
            .pb-siswa td[data-l="Dibayar"] { grid-column:1 / -1; order:3; }
            .pb-siswa td:last-child { order:4; grid-column:1 / -1; }
        }
    </style>
    <?php
}

function pb_flash()
{
    if (empty($_SESSION['pb_flash'])) {
        return;
    }
    [$ok, $msg] = $_SESSION['pb_flash'];
    unset($_SESSION['pb_flash']);
    echo '<div class="alert alert-' . ($ok ? 'success' : 'danger') . ' alert-dismissible fade show">'
        . e($msg) . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}

function pb_render_stats($s)
{
    ?>
    <div class="pb-stats">
        <div class="pb-stat"><div class="lbl">Jumlah Siswa</div><div class="val"><?= $s['siswa'] ?></div></div>
        <div class="pb-stat ok"><div class="lbl">Lunas</div><div class="val"><?= $s['lunas'] ?></div></div>
        <div class="pb-stat part"><div class="lbl">DP / Cicil</div><div class="val"><?= $s['sebagian'] ?></div></div>
        <div class="pb-stat no"><div class="lbl">Belum Bayar</div><div class="val"><?= $s['belum'] ?></div></div>
        <div class="pb-stat"><div class="lbl">Total Terkumpul</div><div class="val" style="font-size:18px"><?= pb_rp($s['total']) ?></div></div>
    </div>
    <?php
}

/** Tabel status siswa + tombol input. */
function pb_render_siswa($rows, $jenis, $bulan, $tahun, $kelasLabel)
{
    $periode = $jenis['bulanan'] ? pb_bulan($bulan) . ' ' . $tahun : 'Tahun ' . $tahun;
    ?>
    <div class="pb-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <h6 class="mb-0"><i class="fas fa-users me-1"></i> <?= e($kelasLabel) ?> &middot; <?= e($jenis['nama']) ?> (<?= pb_rp($jenis['nominal']) ?>) &middot; <?= e($periode) ?></h6>
            <div class="pb-cari no-print">
                <i class="fas fa-search"></i>
                <input type="search" class="form-control form-control-sm" data-pbcari placeholder="Cari nama / NISN siswa..." autocomplete="off">
            </div>
            <div class="btn-group btn-group-sm" role="group">
                <button type="button" class="btn btn-outline-secondary active" data-pbf="all">Semua</button>
                <button type="button" class="btn btn-outline-danger" data-pbf="belum">Belum</button>
                <button type="button" class="btn btn-outline-warning" data-pbf="sebagian">DP/Cicil</button>
                <button type="button" class="btn btn-outline-success" data-pbf="lunas">Lunas</button>
            </div>
        </div>
        <?php if (!$rows) { ?>
            <p class="text-muted mb-0">Belum ada siswa di kelas ini.</p>
        <?php } else { ?>
        <div class="table-responsive">
            <table class="table pb-table pb-siswa mb-0">
                <thead><tr><th>#</th><th>Nama Siswa</th><th>NISN</th><th>Dibayar</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($rows as $i => $r) { ?>
                    <tr data-status="<?= $r['status'] ?>" data-cari="<?= e(mb_strtolower($r['nama'] . ' ' . $r['nik'])) ?>" id="pb-row-<?= e($r['nik']) ?>" class="<?= ($_GET['hl'] ?? '') === $r['nik'] ? 'pb-hl' : '' ?>">
                        <td data-l="No"><?= $i + 1 ?></td>
                        <td data-l="Nama"><strong><?= e($r['nama']) ?></strong></td>
                        <td data-l="NISN"><small class="text-muted"><?= e($r['nik']) ?></small></td>
                        <td data-l="Dibayar"><span class="pb-r"><?= $r['dibayar'] > 0 ? pb_rp($r['dibayar']) . '<br><small class="text-muted">' . e($r['metode']) . '</small>' : '-' ?></span></td>
                        <td data-l="Status"><span class="pb-badge <?= $r['status'] ?>"><?= e(pb_status_label($r)) ?></span></td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-primary" onclick="pbOpen('<?= e($r['nik']) ?>', '<?= e(addslashes($r['nama'])) ?>', <?= max(0, (int) $jenis['nominal'] - (int) $r['dibayar']) ?>, '<?= $r['status'] ?>', <?= (int) $r['dibayar'] ?>)">
                                <i class="fas fa-plus"></i> Input
                            </button>
                        </td>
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

/** Modal input pembayaran. */
function pb_render_modal($jenisList, $jenis, $bulan, $tahun)
{
    ?>
    <div class="modal fade" id="pbModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form method="post" class="modal-content" autocomplete="off">
                <?= csrf_field() ?>
                <input type="hidden" name="pb_action" value="simpan">
                <input type="hidden" name="nik" id="pb_nik">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-money-bill-wave me-1"></i> Input Pembayaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning py-2 small d-none" id="pb_warn_lunas">
                        <i class="fas fa-exclamation-triangle"></i> Siswa ini sudah <strong>lunas</strong> untuk <?= e($jenis['nama']) ?> periode ini. Pastikan ini bukan input ganda.
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Siswa</label>
                        <input type="text" class="form-control" id="pb_nama" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Pembayaran</label>
                        <select name="jenis_id" id="pb_jenis" class="form-select" required data-awal="<?= (int) $jenis['id'] ?>">
                            <?php foreach ($jenisList as $j) { ?>
                                <option value="<?= $j['id'] ?>" data-nominal="<?= (int) $j['nominal'] ?>" <?= $j['id'] == $jenis['id'] ? 'selected' : '' ?>>
                                    <?= e($j['nama']) ?> - <?= pb_rp($j['nominal']) ?>
                                </option>
                            <?php } ?>
                        </select>
                        <small class="text-primary d-none" id="pb_warn_jenis"><i class="fas fa-info-circle"></i> Berbeda dengan yang sedang ditampilkan (<?= e($jenis['nama']) ?>). Setelah disimpan, tampilan pindah ke jenis ini.</small>
                    </div>
                    <div class="row">
                        <div class="col-7 mb-3">
                            <label class="form-label">Bulan</label>
                            <select name="bulan" id="pb_bulan" class="form-select" required>
                                <?php foreach (pb_bulan() as $n => $b) { ?>
                                    <option value="<?= $n ?>" <?= $n == $bulan ? 'selected' : '' ?>><?= $b ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="col-5 mb-3">
                            <label class="form-label">Tahun</label>
                            <input type="number" name="tahun" id="pb_tahun" class="form-control" value="<?= (int) $tahun ?>" min="2020" max="2100" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Pembayaran Melalui</label>
                        <select name="metode" class="form-select" required>
                            <?php foreach (PB_METODE as $m) { ?>
                                <option><?= e($m) ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nominal (angka tanpa titik)</label>
                        <input type="number" name="nominal" id="pb_nominal" class="form-control" min="1" step="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status Pembayaran</label>
                        <select name="status_bayar" id="pb_status_bayar" class="form-select" required>
                            <?php foreach (PB_STATUS_BAYAR as $k => $l) { ?>
                                <option value="<?= $k ?>"><?= e($l) ?></option>
                            <?php } ?>
                        </select>
                        <small class="text-muted">Terisi otomatis dari nominal &amp; sisa tagihan, bisa diubah manual.</small>
                    </div>
                    <div class="mb-1">
                        <label class="form-label">Keterangan <small class="text-muted">(opsional)</small></label>
                        <input type="text" name="keterangan" class="form-control" maxlength="255" placeholder="mis. cicilan ke-2">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
                </div>
            </form>
        </div>
    </div>
    <?php
}

/** Riwayat transaksi. $role/$by menentukan tombol hapus. */
function pb_render_riwayat($rows, $role, $by, $showKelas = false, $jenisAktif = null, $bulan = 0, $tahun = 0)
{
    $hl = $_GET['hl'] ?? '';
    ?>
    <div class="pb-card">
        <h6 class="mb-1"><i class="fas fa-history me-1"></i> Riwayat Pembayaran<?= $bulan ? ' &middot; ' . pb_bulan($bulan) . ' ' . (int) $tahun : '' ?></h6>
        <p class="small text-muted mb-2">Menampilkan <strong>semua jenis</strong> pembayaran yang dicatat untuk bulan ini<?= $jenisAktif ? ', jenis yang sedang ditampilkan (' . e($jenisAktif['nama']) . ') ditebalkan' : '' ?>.</p>
        <?php if (!$rows) { ?>
            <p class="text-muted mb-0">Belum ada transaksi pada periode ini.</p>
        <?php } else { ?>
        <div class="table-responsive">
            <table class="table pb-table table-sm mb-0">
                <thead><tr><th>Waktu</th><th>Siswa</th><?= $showKelas ? '<th>Kelas</th>' : '' ?><th>Pembayaran</th><th>Bulan</th><th>Metode</th><th>Nominal</th><th>Status</th><th>Diinput</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r) {
                    $bolehHapus = $role === 'admin' || ($r['input_role'] === 'guru' && $r['input_by'] === $by);
                    $aktif = $jenisAktif && (int) $r['jenis_id'] === (int) $jenisAktif['id']; ?>
                    <tr class="<?= $aktif ? '' : 'text-muted' ?> <?= $hl !== '' && $hl === $r['nik'] && $aktif ? 'pb-hl' : '' ?>">
                        <td data-l="Waktu"><small><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></small></td>
                        <td data-l="Siswa"><?= e($r['siswa'] ?: $r['nik']) ?></td>
                        <?= $showKelas ? '<td data-l="Kelas">' . e($r['kode_kelas']) . '</td>' : '' ?>
                        <td data-l="Pembayaran"><span class="badge <?= $aktif ? 'bg-primary' : 'bg-secondary-subtle text-secondary-emphasis' ?>"><?= e($r['jenis']) ?></span></td>
                        <td data-l="Bulan"><?= pb_bulan($r['bulan']) . ' ' . (int) $r['tahun'] ?></td>
                        <td data-l="Metode"><?= e($r['metode']) ?></td>
                        <td data-l="Nominal"><span class="pb-r"><strong><?= pb_rp($r['nominal']) ?></strong><?= $r['keterangan'] ? '<br><small class="text-muted">' . e($r['keterangan']) . '</small>' : '' ?></span></td>
                        <td data-l="Status"><?= pb_badge_bayar($r['status_bayar'] ?? null) ?></td>
                        <td data-l="Diinput"><small><?= e($r['input_nama']) ?> <span class="text-muted">(<?= e($r['input_role']) ?>)</span></small></td>
                        <td class="text-end">
                            <?php if ($bolehHapus) { ?>
                            <form method="post" class="d-inline" onsubmit="return confirm('Hapus data pembayaran ini?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="pb_action" value="hapus">
                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="fas fa-trash"></i></button>
                            </form>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?php } ?>
    </div>
    <?php
}

function pb_js()
{
    ?>
    <script>
        // Konteks saran status: known = jumlah yang sudah dibayar diketahui (jenis/periode yang ditampilkan).
        var pbCtx = { known: true, sisa: 0, dibayar: 0, target: 0 }, pbManual = false;
        function pbSaranStatus() {
            if (pbManual) { return; }
            var nom = parseInt(document.getElementById('pb_nominal').value || '0', 10);
            var st;
            if (pbCtx.known) {
                st = nom >= pbCtx.sisa ? 'LUNAS' : (pbCtx.dibayar > 0 ? 'CICIL' : 'DP');
            } else {
                st = nom >= pbCtx.target ? 'LUNAS' : 'DP';
            }
            document.getElementById('pb_status_bayar').value = st;
        }
        function pbOpen(nik, nama, sisa, status, dibayar) {
            document.getElementById('pb_nik').value = nik;
            document.getElementById('pb_nama').value = nama;
            var sel = document.getElementById('pb_jenis');
            sel.value = sel.dataset.awal;
            document.getElementById('pb_warn_jenis').classList.add('d-none');
            document.getElementById('pb_warn_lunas').classList.toggle('d-none', status !== 'lunas');
            var def = parseInt(sel.options[sel.selectedIndex].dataset.nominal || '0', 10);
            document.getElementById('pb_nominal').value = sisa > 0 ? sisa : def;
            pbCtx = { known: true, sisa: sisa, dibayar: dibayar || 0, target: def };
            pbManual = false;
            pbSaranStatus();
            bootstrap.Modal.getOrCreateInstance(document.getElementById('pbModal')).show();
        }
        function pbJenisNominal() {
            var sel = document.getElementById('pb_jenis');
            return parseInt(sel.options[sel.selectedIndex].dataset.nominal || '0', 10);
        }
        document.addEventListener('change', function (ev) {
            var id = ev.target && ev.target.id;
            if (id === 'pb_jenis') {
                document.getElementById('pb_nominal').value = ev.target.options[ev.target.selectedIndex].dataset.nominal || '';
                var beda = ev.target.value !== ev.target.dataset.awal;
                document.getElementById('pb_warn_jenis').classList.toggle('d-none', !beda);
                document.getElementById('pb_warn_lunas').classList.add('d-none');
                // Jumlah yang sudah dibayar untuk jenis lain tidak diketahui di halaman ini.
                pbCtx = { known: false, sisa: 0, dibayar: 0, target: pbJenisNominal() };
                pbSaranStatus();
            } else if (id === 'pb_bulan' || id === 'pb_tahun') {
                pbCtx = { known: false, sisa: 0, dibayar: 0, target: pbJenisNominal() };
                pbSaranStatus();
            } else if (id === 'pb_status_bayar') {
                pbManual = true;
            }
        });
        document.addEventListener('input', function (ev) {
            if (ev.target && ev.target.id === 'pb_nominal') { pbSaranStatus(); }
        });
        (function () {
            var hl = document.querySelector('tr.pb-hl');
            if (hl) { hl.scrollIntoView({ block: 'center' }); setTimeout(function () { hl.classList.remove('pb-hl'); }, 4000); }
        })();
        // Filter status + pencarian nama/NISN (dipakai tabel siswa & laporan tunggakan).
        var pbFilter = 'all';
        function pbTerapkan() {
            var q = '';
            document.querySelectorAll('[data-pbcari]').forEach(function (i) { if (i.value) { q = i.value.trim().toLowerCase(); } });
            document.querySelectorAll('.pb-table tbody').forEach(function (tb) {
                var rows = tb.querySelectorAll('tr[data-cari]');
                if (!rows.length) { return; }
                var tampil = 0;
                rows.forEach(function (tr) {
                    var s = tr.dataset.status;
                    var okStatus = !s || pbFilter === 'all' || s === pbFilter;
                    var okCari = !q || tr.dataset.cari.indexOf(q) !== -1;
                    tr.style.display = (okStatus && okCari) ? '' : 'none';
                    if (okStatus && okCari) { tampil++; }
                });
                var kosong = tb.closest('.pb-card') && tb.closest('.pb-card').querySelector('[data-pbkosong]');
                if (kosong) { kosong.classList.toggle('d-none', tampil > 0); }
            });
        }
        document.querySelectorAll('[data-pbcari]').forEach(function (i) {
            i.addEventListener('input', pbTerapkan);
            i.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); } });
        });
        document.querySelectorAll('[data-pbf]').forEach(function (b) {
            b.addEventListener('click', function () {
                document.querySelectorAll('[data-pbf]').forEach(function (x) { x.classList.remove('active'); });
                b.classList.add('active');
                pbFilter = b.dataset.pbf;
                pbTerapkan();
            });
        });
    </script>
    <?php
}

/** Ambil filter dari GET dengan default yang wajar. */
function pb_filter($c, $jenisList)
{
    $jid = (int) ($_GET['jenis'] ?? 0);
    $jenis = null;
    foreach ($jenisList as $j) {
        if ($j['id'] == $jid) {
            $jenis = $j;
        }
    }
    if (!$jenis) {
        $jenis = $jenisList[0] ?? null;
    }
    $bulan = (int) ($_GET['bulan'] ?? date('n'));
    $bulan = ($bulan >= 1 && $bulan <= 12) ? $bulan : (int) date('n');
    $tahun = (int) ($_GET['tahun'] ?? date('Y'));
    $tahun = ($tahun >= 2020 && $tahun <= 2100) ? $tahun : (int) date('Y');
    return [$jenis, $bulan, $tahun];
}
