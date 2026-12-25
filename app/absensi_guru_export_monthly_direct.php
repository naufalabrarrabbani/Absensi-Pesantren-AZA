<?php
session_start();
error_reporting(0);
include '../include/koneksi.php';

// Check if user is logged in
if (!isset($_SESSION['level'])) {
    header('location:../login.php');
    exit();
}

$month = $_GET['month'] ?? date('Y-m');
$mapel = $_GET['mata_pelajaran'] ?? '';
$download = $_GET['download'] ?? '0';

if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}
$month_ts = strtotime($month . '-01');

// If download is requested, set proper headers (sama seperti rekap siswa)
if ($download == '1') {
    $filename = 'Laporan_Absensi_Guru_' . date('F_Y', $month_ts);
    if ($mapel) {
        $filename .= '_' . preg_replace('/[^A-Za-z0-9_-]+/', '_', $mapel);
    }
    $filename .= '.html';

    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Transfer-Encoding: binary');
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    header('Pragma: public');
    header('Expires: 0');
}

$d_aplikasi = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * from aplikasi"));

// Hari kerja (Senin-Jumat) pada bulan ini, sampai hari ini bila bulan berjalan
$first_day = new DateTime($month . '-01');
$last_day = new DateTime($first_day->format('Y-m-t'));
$today = new DateTime('today');
if ($last_day > $today) {
    $last_day = $today;
}
$working_days = [];
for ($d = clone $first_day; $d <= $last_day; $d->modify('+1 day')) {
    if ((int)$d->format('N') <= 5) {
        $working_days[$d->format('Y-m-d')] = true;
    }
}
$total_hari_kerja = count($working_days);

// Filter mata pelajaran
$mapel_filter = '';
if ($mapel !== '') {
    $mapel_esc = mysqli_real_escape_string($GLOBALS["___mysqli_ston"], $mapel);
    $mapel_filter = " AND g.mata_pelajaran = '$mapel_esc'";
}

$attendance_query = "
    SELECT g.nip, g.nama, g.mata_pelajaran, a.tanggal, a.masuk, a.pulang, a.ijin, a.status_tidak_masuk
    FROM guru g
    LEFT JOIN absensi_guru a ON g.nip = a.nip AND DATE_FORMAT(a.tanggal, '%Y-%m') = '$month'
    WHERE 1=1 $mapel_filter
    ORDER BY g.nama ASC, a.tanggal DESC
";
$attendance_result = mysqli_query($GLOBALS["___mysqli_ston"], $attendance_query);

$teacher_data = array();
while ($data = mysqli_fetch_array($attendance_result)) {
    if (!isset($teacher_data[$data['nip']])) {
        $teacher_data[$data['nip']] = array('info' => $data, 'attendance' => array());
    }
    if ($data['tanggal']) {
        $teacher_data[$data['nip']]['attendance'][$data['tanggal']] = $data;
    }
}

$grand_total_hadir = 0;
$grand_total_ijin = 0;
$grand_total_sakit = 0;
$grand_total_alpha = 0;

ob_start();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Absensi Guru</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            margin: 0;
            color: #333;
        }
        
        .container {
            max-width: 100%;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 25px;
            border-bottom: 3px solid #4640DE;
            padding-bottom: 15px;
        }
        
        .header h1 {
            margin: 0;
            color: #4640DE;
            font-size: 20px;
            font-weight: bold;
        }
        
        .header h2 {
            margin: 5px 0;
            color: #666;
            font-weight: normal;
            font-size: 16px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            font-size: 10px;
        }
        
        th {
            background-color: #4640DE;
            color: white;
            padding: 10px 6px;
            text-align: center;
            border: 1px solid #333;
            font-weight: bold;
            font-size: 10px;
        }
        
        td {
            padding: 8px 6px;
            border: 1px solid #666;
            text-align: center;
            vertical-align: middle;
        }
        
        .text-left {
            text-align: left;
        }
        
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        
        .total-row {
            background-color: #e9ecef;
            font-weight: bold;
        }
        
        .summary {
            margin-top: 25px;
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
        }
        
        .summary h3 {
            margin-top: 0;
            color: #4640DE;
            font-size: 16px;
            border-bottom: 2px solid #4640DE;
            padding-bottom: 5px;
        }
        
        .summary-table {
            border: none;
            width: 100%;
            font-size: 11px;
        }
        
        .summary-table td {
            border: none;
            padding: 4px 15px 4px 0;
            text-align: left;
        }
        
        .buttons {
            text-align: center;
            margin: 20px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .btn {
            background: #4640DE;
            color: white;
            padding: 12px 25px;
            text-decoration: none;
            border-radius: 5px;
            display: inline-block;
            margin: 5px;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }
        
        .btn-success {
            background: #28a745;
        }
        
        .btn-secondary {
            background: #6c757d;
        }
        
        @media print {
            .buttons { display: none; }
            body { margin: 0; }
            .container { padding: 10px; }
        }
    </style>
    <style id="portrait-mobile">
        /* Portrait: cetak A4 portrait, tampilan layar selebar kertas A4 */
        @media print { @page { size: A4 portrait; margin: 10mm; } }
        @media screen { .container { max-width: 820px; } }
        .tot-mobile { display: none; }
        /* HP */
        @media screen and (max-width: 640px) {
            .container { padding: 10px; }
            .buttons { padding: 10px; }
            .buttons p { font-size: 12px; }
            .btn { padding: 11px 16px; font-size: 13px; }
            .header h1 { font-size: 17px; }
            .header h2 { font-size: 13px; }
            .container > table { font-size: 10px; }
            .container > table th { width: auto !important; font-size: 9px; padding: 7px 2px; }
            .container > table td { padding: 7px 2px; }
            /* sembunyikan NISN/NIP (kolom 2) */
            .container > table th:nth-child(2), .container > table tr:not(.total-row) td:nth-child(2) { display: none; }
            .tot-desktop { display: none; }
            .tot-mobile { display: table-cell; }
            .summary { padding: 10px; }
            .summary-table td { padding: 4px 8px 4px 0; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="buttons">
            <strong>📄 Laporan Absensi Guru</strong> - Periode: <?= date('F Y', $month_ts); ?>
            <br><br>
            <p style="background: #e3f2fd; padding: 10px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #2196f3;">
                <strong>💡 Cara Download PDF:</strong><br>
                1. Klik tombol "Print/Save as PDF" di bawah<br>
                2. Pilih "Save as PDF" sebagai printer destination<br>
                3. Klik "Save" untuk download file PDF
            </p>
            <button onclick="window.print()" class="btn btn-success">🖨️ Print/Save as PDF</button>
            <a href="absensi_guru_modern.php" class="btn btn-secondary">← Kembali</a>
        </div>

        <div class="header">
            <h1><?= htmlspecialchars($d_aplikasi['nama_aplikasi']); ?></h1>
            <h2>Laporan Absensi Guru</h2>
            <h2>Periode: <?= date('F Y', $month_ts); ?></h2>
            <?php if ($mapel !== ''): ?>
                <h3>Mata Pelajaran: <?= htmlspecialchars($mapel); ?></h3>
            <?php endif; ?>
            <h3 style="font-weight: normal; font-size: 12px;">Hari kerja (Senin-Jumat): <?= $total_hari_kerja; ?> hari</h3>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 12%;">NIP</th>
                    <th style="width: 23%;">Nama Guru</th>
                    <th style="width: 17%;">Mata Pelajaran</th>
                    <th style="width: 9%;">Total Hadir</th>
                    <th style="width: 8%;">Total Izin</th>
                    <th style="width: 8%;">Total Sakit</th>
                    <th style="width: 8%;">Total Alpha</th>
                    <th style="width: 6%;">%</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $no = 1;
                foreach ($teacher_data as $nip => $teacher) {
                    $data = $teacher['info'];
                    $total_hadir = 0;
                    $total_ijin = 0;
                    $total_sakit = 0;
                    $total_alpha = 0;

                    // Hitung per hari kerja; hari tanpa data = Alpha
                    foreach ($working_days as $tgl => $_) {
                        $record = $teacher['attendance'][$tgl] ?? null;
                        if (!$record) {
                            $total_alpha++;
                        } elseif ($record['ijin']) {
                            $total_ijin++;
                        } elseif ($record['masuk'] && !$record['status_tidak_masuk']) {
                            $total_hadir++;
                        } elseif ($record['status_tidak_masuk'] == 'izin') {
                            $total_ijin++;
                        } elseif ($record['status_tidak_masuk'] == 'sakit') {
                            $total_sakit++;
                        } else {
                            $total_alpha++;
                        }
                    }
                    // Kehadiran di akhir pekan / hari non-kerja tetap dihitung hadir
                    foreach ($teacher['attendance'] as $tgl => $record) {
                        if (!isset($working_days[$tgl]) && $record['masuk'] && !$record['ijin'] && !$record['status_tidak_masuk']) {
                            $total_hadir++;
                        }
                    }

                    $total_all_records = $total_hadir + $total_ijin + $total_sakit + $total_alpha;
                    $persentase = $total_all_records > 0 ? round(($total_hadir / $total_all_records) * 100, 1) : 0;

                    $grand_total_hadir += $total_hadir;
                    $grand_total_ijin += $total_ijin;
                    $grand_total_sakit += $total_sakit;
                    $grand_total_alpha += $total_alpha;
                ?>
                <tr>
                    <td><?= $no++; ?></td>
                    <td><?= htmlspecialchars($data['nip']); ?></td>
                    <td class="text-left"><?= htmlspecialchars($data['nama']); ?></td>
                    <td><?= htmlspecialchars($data['mata_pelajaran'] ?: '-'); ?></td>
                    <td><?= $total_hadir; ?></td>
                    <td><?= $total_ijin; ?></td>
                    <td><?= $total_sakit; ?></td>
                    <td><?= $total_alpha; ?></td>
                    <td><?= $persentase; ?>%</td>
                </tr>
                <?php } ?>
                <tr class="total-row">
                    <td colspan="4" class="tot-desktop"><strong>TOTAL</strong></td>
                    <td colspan="3" class="tot-mobile"><strong>TOTAL</strong></td>
                    <td><strong><?= $grand_total_hadir; ?></strong></td>
                    <td><strong><?= $grand_total_ijin; ?></strong></td>
                    <td><strong><?= $grand_total_sakit; ?></strong></td>
                    <td><strong><?= $grand_total_alpha; ?></strong></td>
                    <td><strong>
                        <?php
                        $grand_total_all = $grand_total_hadir + $grand_total_ijin + $grand_total_sakit + $grand_total_alpha;
                        echo $grand_total_all > 0 ? round(($grand_total_hadir / $grand_total_all) * 100, 1) : 0;
                        ?>%
                    </strong></td>
                </tr>
            </tbody>
        </table>

        <div class="summary">
            <h3>Ringkasan Laporan</h3>
            <table class="summary-table">
                <tr><td><strong>Total Guru:</strong></td><td><?= count($teacher_data); ?> orang</td></tr>
                <tr><td><strong>Total Kehadiran:</strong></td><td><?= $grand_total_hadir; ?> hari</td></tr>
                <tr><td><strong>Total Izin:</strong></td><td><?= $grand_total_ijin; ?> hari</td></tr>
                <tr><td><strong>Total Sakit:</strong></td><td><?= $grand_total_sakit; ?> hari</td></tr>
                <tr><td><strong>Total Alpha:</strong></td><td><?= $grand_total_alpha; ?> hari</td></tr>
                <tr><td><strong>Tanggal Cetak:</strong></td><td><?= date('d F Y H:i:s'); ?></td></tr>
            </table>
        </div>
    </div>
</body>
</html>
<?php
$html_content = ob_get_clean();
echo $html_content;
?>
