<?php
include '../include/koneksi.php';
// memulai session

session_start();
error_reporting(0);
/**
 * Jika Tidak login atau sudah login tapi bukan sebagai admin
 * maka akan dibawa kembali kehalaman login atau menuju halaman yang seharusnya.
 */
if ( !isset($_SESSION['username'])) {
	header('location:../login.php');
	exit();
}

$d_aplikasi = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * from aplikasi"));

// Query untuk data siswa
$s_karyawan = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * from karyawan ORDER BY nama ASC");
$t_karyawan = mysqli_num_rows($s_karyawan);

// Query untuk data guru
$s_guru = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * from guru ORDER BY nama ASC");
$t_guru = mysqli_num_rows($s_guru);

// Peta kode kelas -> nama kelas, dan daftar kelas yang punya siswa
$kelas_map = [];
$kq = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT kode_kelas, nama_kelas FROM kelas");
while ($kr = mysqli_fetch_assoc($kq)) { $kelas_map[$kr['kode_kelas']] = $kr['nama_kelas']; }
$kelas_list = [];
$kq = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT job_title, COUNT(*) AS jml FROM karyawan WHERE job_title IS NOT NULL AND job_title <> '' GROUP BY job_title");
while ($kr = mysqli_fetch_assoc($kq)) {
    $kelas_list[] = ['kode' => $kr['job_title'], 'nama' => $kelas_map[$kr['job_title']] ?? $kr['job_title'], 'jml' => (int)$kr['jml']];
}
usort($kelas_list, function ($a, $b) { return strnatcasecmp($a['nama'], $b['nama']); });
?>
<!doctype html>
<html lang="en">

<head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <!-- QR Code Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrious/4.0.2/qrious.min.js"></script>

    <!-- JSZip for bulk download -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>

    <!-- FileSaver for download -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/FileSaver.js/2.0.5/FileSaver.min.js"></script>

    <style>
        @import url("https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap");
        
        html, body {
            font-family: "Poppins";
            font-style: normal;
            background-color: #F8F8FA;
            overflow-x: hidden;
            position: relative;
        }

        .btn-statistics, .nav-input, .nav-input-group .btn-nav-input, .nav .btn-notif, #toggle-navbar {
            background-color: transparent;
            border: none;
            outline: none;
        }

        .screen-cover {
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            right: 0;
            background-color: rgba(0, 0, 0, 0.4);
            display: block;
        }

        #toggle-navbar {
            margin-right: 15px;
            display: block;
        }
        @media (min-width: 1200px) {
            #toggle-navbar {
                display: none;
            }
        }

        aside {
            background-color: #fff;
            padding: 50px 20px;
            padding-bottom: 250px;
            height: 100vh;
            overflow-y: scroll;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 2;
            width: 260px;
        }

        .sidebar-logo {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            text-decoration: none;
            margin-bottom: 30px;
            padding: 0 8px;
        }
        @media (min-width: 1200px) {
            .sidebar-logo {
                padding: 0 16px;
                justify-content: center;
            }
        }
        .sidebar-logo span {
            font-weight: 700;
            font-size: 16px;
            line-height: 22px;
            color: #121F3E;
            margin-top: 8px;
            white-space: nowrap;
            text-align: center;
        }
        
        .sidebar-logo img {
            flex-shrink: 0;
        }
        
        .sidebar-logo .logo-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            flex: 1;
            min-width: 0;
        }
        
        .sidebar-title {
            font-weight: 400;
            font-size: 14px;
            line-height: 21px;
            color: #ABB3C4;
            margin-top: 40px;
            margin-bottom: 12px;
        }
        
        .sidebar-item {
            text-decoration: none;
            display: block;
            background: transparent;
            height: 46px;
            border-radius: 16px;
            padding: 0 11px;
            margin-bottom: 8px;
            display: flex;
            justify-content: flex-start;
            align-items: center;
            transition: all 0.3s ease;
        }
        .sidebar-item.active {
            background: #4640DE;
        }
        .sidebar-item.active span {
            color: #fff;
        }
        .sidebar-item.active svg path,
        .sidebar-item.active i {
            color: #fff;
        }
        .sidebar-item i {
            width: 18px;
            height: 18px;
            margin-right: 20px;
            color: #ABB3C4;
            font-size: 18px;
        }
        .sidebar-item span {
            font-weight: 400;
            font-size: 16px;
            line-height: 24px;
            color: #121F3E;
        }

        .sidebar-item:hover {
            background: #f8f9fa;
            text-decoration: none;
        }

        .nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            padding: 50px 14px 24px 14px;
        }
        @media (min-width: 1200px) {
            .nav {
                padding: 50px 64px 24px 0px;
            }
        }

        .nav-title {
            font-weight: 600;
            font-size: 32px;
            line-height: 48px;
            color: #121F3E;
        }

        .content {
            padding: 10px 14px 24px 14px;
        }
        @media (min-width: 1200px) {
            .content {
                padding: 0px 64px 0px 0px;
            }
        }

        .content-title {
            font-weight: 500;
            font-size: 20px;
            line-height: 30px;
            color: #121F3E;
        }

        .content-desc {
            font-weight: 400;
            font-size: 16px;
            line-height: 24px;
            color: #ABB3C4;
        }

        .qr-card {
            background: #fff;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }

        .qr-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .qr-item {
            background: #fff;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }

        .qr-item:hover {
            transform: translateY(-5px);
        }

        .qr-canvas {
            margin: 15px 0;
        }

        .qr-name {
            font-weight: 600;
            font-size: 16px;
            color: #121F3E;
            margin-bottom: 5px;
        }

        .qr-id {
            font-size: 14px;
            color: #ABB3C4;
            margin-bottom: 15px;
        }

        .btn-generate {
            background: linear-gradient(135deg, #4640DE 0%, #6366F1 100%);
            color: white;
            border: none;
            border-radius: 12px;
            padding: 12px 25px;
            font-weight: 500;
            transition: all 0.3s ease;
            margin: 5px;
        }

        .btn-generate:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(70, 64, 222, 0.3);
            color: white;
        }

        .btn-download {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 8px 15px;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.3s ease;
            margin-top: 10px;
        }

        .btn-download:hover {
            transform: translateY(-1px);
            color: white;
        }

        .btn-download-all {
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
            color: white;
            border: none;
            border-radius: 12px;
            padding: 12px 25px;
            font-weight: 500;
            transition: all 0.3s ease;
            margin: 5px;
        }

        .btn-download-all:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(245, 158, 11, 0.3);
            color: white;
        }

        .toggle-section {
            background: #fff;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }

        .section-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .tab-btn {
            background: #f8f9fa;
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            font-weight: 500;
            transition: all 0.3s ease;
            color: #6c757d;
        }

        .tab-btn.active {
            background: #4640DE;
            color: white;
        }

        .loading {
            display: none;
            text-align: center;
            padding: 20px;
        }

        .loading.show {
            display: block;
        }

        .spinner-border {
            color: #4640DE;
        }

        .progress-container {
            margin: 20px 0;
            display: none;
        }

        .progress-container.show {
            display: block;
        }
    
        .mode-panel { background: #f8f9fc; border-radius: 14px; padding: 16px; margin-top: 18px; }
        .mode-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
        .mode-tab { border: 2px solid #e5e8f0; background: #fff; border-radius: 10px; padding: 8px 16px; font-size: 14px; font-weight: 500; color: #121F3E; cursor: pointer; }
        .mode-tab.active { background: #4640DE; border-color: #4640DE; color: #fff; }
        .mode-fields { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; }
        .mode-fields .fld { flex: 1 1 220px; min-width: 200px; position: relative; }
        .mode-fields label { font-size: 13px; font-weight: 500; margin-bottom: 4px; display: block; color: #4a5568; }
        .mode-fields select, .mode-fields input[type=text] { width: 100%; padding: 10px 12px; border: 2px solid #e5e8f0; border-radius: 10px; font: inherit; font-size: 14px; background: #fff; }
        .mode-fields select:focus, .mode-fields input:focus { outline: none; border-color: #4640DE; }
        .mode-count { font-size: 13px; color: #6b7690; margin-top: 10px; }
        .suggest { position: absolute; left: 0; right: 0; top: 100%; margin-top: 4px; background: #fff; border: 2px solid #e5e8f0; border-radius: 10px; box-shadow: 0 10px 25px rgba(0,0,0,.12); z-index: 20; max-height: 260px; overflow-y: auto; }
        .suggest .item { padding: 9px 12px; cursor: pointer; display: flex; justify-content: space-between; gap: 10px; font-size: 14px; }
        .suggest .item small { color: #6b7690; white-space: nowrap; }
        .suggest .item:hover, .suggest .item.active { background: #eceafc; }
        .suggest .empty { padding: 10px 12px; color: #8a93a8; font-size: 13px; }
        .qr-canvas { width: 200px; height: 200px; }
</style>

    <title><?= $d_aplikasi['nama_aplikasi']; ?> - Generate QR Code</title>
    <link rel="stylesheet" href="assets/sidebar.css?v=3">
    <script src="assets/sidebar.js?v=1"></script>
</head>

<body>

    <div class="screen-cover d-none d-xl-none"></div>

    <div class="row">
        <div class="col-12 col-lg-3 col-navbar d-none d-xl-block">

            <aside class="sidebar">
                <a href="#" class="sidebar-logo">
                    <div class="logo-container">
                        <img src="../images/logo smp.png" alt="Logo" style="width: 48px; height: 48px; border-radius: 12px; object-fit: cover;">
                        <span><?= $d_aplikasi['nama_aplikasi']; ?></span>
                    </div>

                    <button id="toggle-navbar" onclick="toggleNavbar()">
                        <i class="fas fa-times"></i>
                    </button>
                </a>

                <h5 class="sidebar-title">Daily Use</h5>

                <a href="./home_modern.php" class="sidebar-item" onclick="toggleActive(this)">
                    <i class="fas fa-th"></i>
                    <span>Overview</span>
                </a>

                <a href="karyawan_modern.php" class="sidebar-item" onclick="toggleActive(this)">
                    <i class="fas fa-users"></i>
                    <span>Siswa</span>
                </a>

                <a href="guru_modern.php" class="sidebar-item" onclick="toggleActive(this)">
                    <i class="fas fa-chalkboard-teacher"></i>
                    <span>Guru</span>
                </a>

                <a href="absensi_modern.php" class="sidebar-item" onclick="toggleActive(this)">
                    <i class="fas fa-clipboard-list"></i>
                    <span>Absensi Siswa</span>
                </a>

                <a href="absensi_guru_modern.php" class="sidebar-item" onclick="toggleActive(this)">
                    <i class="fas fa-calendar-check"></i>
                    <span>Absensi Guru</span>
                </a>
                <a href="pulang_massal_modern.php" class="sidebar-item" onclick="toggleActive(this)">
                    <i class="fas fa-door-open"></i>
                    <span>Jam Pulang Massal</span>
                </a>
                <a href="rekap_custom_modern.php" class="sidebar-item" onclick="toggleActive(this)">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Rekap Custom</span>
                </a>
                <a href="pembayaran_modern.php" class="sidebar-item" onclick="toggleActive(this)">
                    <i class="fas fa-money-bill-wave"></i>
                    <span>Pembayaran Siswa</span>
                </a>

                <a href="area_modern.php" class="sidebar-item" onclick="toggleActive(this)">
                    <i class="fas fa-map-marker-alt"></i>
                    <span>Area</span>
                </a>

                <a href="generate_qr.php" class="sidebar-item active" onclick="toggleActive(this)">
                    <i class="fas fa-qrcode"></i>
                    <span>Generate QR</span>
                </a>

                <h5 class="sidebar-title">Others</h5>

                <a href="setting_modern.php" class="sidebar-item" onclick="toggleActive(this)">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>

                <a href="../controllers/logout.php" class="sidebar-item">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>

            </aside>

        </div>

        <div class="col-12 col-xl-9">
            <div class="nav">
                <div class="d-flex justify-content-between align-items-center w-100 mb-3 mb-md-0">
                    <div class="d-flex justify-content-start align-items-center">
                        <button id="toggle-navbar" onclick="toggleNavbar()">
                            <i class="fas fa-bars" style="font-size: 20px; color: #121F3E;"></i>
                        </button>
                        <h2 class="nav-title">Generate QR Code</h2>
                    </div>
                </div>
            </div>

            <div class="content">
                <!-- Toggle Section -->
                <div class="toggle-section">
                    <div class="section-tabs">
                        <button class="tab-btn active" onclick="switchTab('siswa', this)">
                            <i class="fas fa-users"></i> Siswa (<?= $t_karyawan; ?>)
                        </button>
                        <button class="tab-btn" onclick="switchTab('guru', this)">
                            <i class="fas fa-chalkboard-teacher"></i> Guru (<?= $t_guru; ?>)
                        </button>
                    </div>

                    <div class="d-flex justify-content-between align-items-center flex-wrap">
                        <div>
                            <h4 class="content-title mb-2">QR Code Generator</h4>
                            <p class="content-desc">Generate QR codes for attendance system</p>
                        </div>
                        <div>
                            <button class="btn-generate" onclick="generateAllQR()">
                                <i class="fas fa-qrcode"></i> Generate QR
                            </button>
                            <button class="btn-download-all" onclick="downloadAllQR()" id="downloadAllBtn" disabled>
                                <i class="fas fa-download"></i> Download All
                            </button>
                            <button class="btn" style="background: #dc3545; color: white; border: none; border-radius: 8px; padding: 8px 15px; margin: 5px;" onclick="testQR()">
                                <i class="fas fa-test"></i> Test QR
                            </button>
                        </div>
                    </div>

                    <!-- Pilihan generate -->
                    <div class="mode-panel">
                        <div class="mode-tabs" id="modeTabs"></div>
                        <div class="mode-fields">
                            <div class="fld" id="fldKelas" style="display:none;">
                                <label for="selKelas">Kelas</label>
                                <select id="selKelas" onchange="onKelasChange()">
                                    <option value="">-- Pilih Kelas --</option>
                                    <?php foreach ($kelas_list as $k): ?>
                                        <option value="<?= htmlspecialchars($k['kode']); ?>"><?= htmlspecialchars($k['nama']); ?> (<?= $k['jml']; ?> siswa)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="fld" id="fldNama" style="display:none;">
                                <label for="cariNama" id="lblNama">Nama Siswa</label>
                                <input type="text" id="cariNama" autocomplete="off" placeholder="Ketik nama...">
                                <div class="suggest" id="suggest" style="display:none;"></div>
                            </div>
                        </div>
                        <div class="mode-count" id="modeCount"></div>
                    </div>

                    <!-- Progress Bar -->
                    <div class="progress-container" id="progressContainer">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span>Generating QR Codes...</span>
                            <span id="progressText">0%</span>
                        </div>
                        <div class="progress">
                            <div class="progress-bar" id="progressBar" role="progressbar" style="width: 0%"></div>
                        </div>
                    </div>

                    <!-- Loading -->
                    <div class="loading" id="loading">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2">Generating QR Codes...</p>
                    </div>
                </div>

                <!-- Siswa Section -->
                <div id="siswa-section" class="qr-section">
                    <div class="qr-grid" id="siswa-grid">
                        <!-- QR codes for students will be generated here -->
                    </div>
                </div>

                <!-- Guru Section -->
                <div id="guru-section" class="qr-section" style="display: none;">
                    <div class="qr-grid" id="guru-grid">
                        <!-- QR codes for teachers will be generated here -->
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        const navbar = document.querySelector('.col-navbar')
        const cover = document.querySelector('.screen-cover')
        const sidebar_items = document.querySelectorAll('.sidebar-item')

        // Data from PHP
        const siswaData = [
            <?php 
            mysqli_data_seek($s_karyawan, 0);
            $first = true;
            while ($siswa = mysqli_fetch_array($s_karyawan)) { 
                if (!$first) echo ",";
                $first = false;
                echo "{";
                echo "id: '" . addslashes($siswa['nik']) . "',";
                echo "nama: '" . addslashes($siswa['nama']) . "',";
                echo "area: '" . addslashes($siswa['area']) . "',";
                echo "lokasi: '" . addslashes($siswa['lokasi']) . "',";
                echo "kelas: '" . addslashes($siswa['job_title']) . "',";
                echo "kelasNama: '" . addslashes($kelas_map[$siswa['job_title']] ?? $siswa['job_title']) . "'";
                echo "}";
            } 
            ?>
        ];

        const guruData = [
            <?php 
            mysqli_data_seek($s_guru, 0);
            $first = true;
            while ($guru = mysqli_fetch_array($s_guru)) { 
                if (!$first) echo ",";
                $first = false;
                echo "{";
                echo "id: '" . addslashes($guru['nip']) . "',";
                echo "nama: '" . addslashes($guru['nama']) . "',";
                echo "mata_pelajaran: '" . addslashes($guru['mata_pelajaran']) . "',";
                echo "alamat: '" . addslashes($guru['alamat']) . "'";
                echo "}";
            } 
            ?>
        ];

        let currentSection = 'siswa';
        let generatedQRs = [];
        let allQRsGenerated = false;

        // Debug data
        console.log('Siswa Data:', siswaData);
        console.log('Guru Data:', guruData);
        console.log('Total Siswa:', siswaData.length);
        console.log('Total Guru:', guruData.length);
        
        // Check QR libraries
        console.log('QRious available:', typeof QRious !== 'undefined');
        console.log('qrcode-generator available:', typeof qrcode !== 'undefined');

        function toggleNavbar() {
            navbar.classList.toggle('d-none')
            cover.classList.toggle('d-none')
        }

        function toggleActive(e) {
            sidebar_items.forEach(function(v, k) {
                v.classList.remove('active')
            })
            e.closest('.sidebar-item').classList.add('active')
        }

        function switchTab(section, btn) {
            // Update active tab
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            // Hide all sections
            document.querySelectorAll('.qr-section').forEach(s => s.style.display = 'none');
            
            // Show selected section
            document.getElementById(section + '-section').style.display = 'block';
            
            currentSection = section;
            allQRsGenerated = false;
            document.getElementById('downloadAllBtn').disabled = true;
            initModePanel();
        }

        // ===== Render QR bergaya (mata "daun" + logo sekolah di tengah) =====
        const LOGO_SRC = '../images/logo_qr.png';
        const QR_PREVIEW = 300;     // kanvas tampilan (ringan di memori)
        const QR_DOWNLOAD = 800;    // resolusi file yang diunduh (dirender saat download)
        let logoImg = null;
        const logoReady = new Promise(function (resolve) {
            const i = new Image();
            i.onload = function () { logoImg = i; resolve(i); };
            i.onerror = function () { console.warn('Logo QR tidak dapat dimuat, QR dibuat tanpa logo'); resolve(null); };
            i.src = LOGO_SRC;
        });

        function roundRect(ctx, x, y, w, h, tl, tr, br, bl) {
            ctx.beginPath();
            ctx.moveTo(x + tl, y);
            ctx.lineTo(x + w - tr, y); ctx.arcTo(x + w, y, x + w, y + tr, tr || 0.0001);
            ctx.lineTo(x + w, y + h - br); ctx.arcTo(x + w, y + h, x + w - br, y + h, br || 0.0001);
            ctx.lineTo(x + bl, y + h); ctx.arcTo(x, y + h, x, y + h - bl, bl || 0.0001);
            ctx.lineTo(x, y + tl); ctx.arcTo(x, y, x + tl, y, tl || 0.0001);
            ctx.closePath();
        }

        function drawQRStyled(canvas, text, QR_PX) {
            const qr = qrcode(0, 'H');                       // koreksi error tertinggi agar logo aman
            qr.addData(text, /^\d+$/.test(text) ? 'Numeric' : 'Byte');
            qr.make();
            const n = qr.getModuleCount();
            const quiet = 3;
            const cell = QR_PX / (n + quiet * 2);
            canvas.width = QR_PX; canvas.height = QR_PX;
            const ctx = canvas.getContext('2d');
            ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, QR_PX, QR_PX);
            ctx.fillStyle = '#000';

            const inEye = (r, c) => (r < 7 && c < 7) || (r < 7 && c >= n - 7) || (r >= n - 7 && c < 7);
            const pos = v => Math.round((quiet + v) * cell);
            for (let r = 0; r < n; r++) {
                for (let c = 0; c < n; c++) {
                    if (inEye(r, c) || !qr.isDark(r, c)) continue;
                    const x0 = pos(c), y0 = pos(r);
                    ctx.fillRect(x0, y0, pos(c + 1) - x0, pos(r + 1) - y0);
                }
            }
            // Tiga "mata" posisi dengan sudut daun (kiri-atas & kanan-bawah membulat)
            function eye(col, row) {
                const x = pos(col), y = pos(row);
                const u = cell;
                ctx.fillStyle = '#000';
                roundRect(ctx, x, y, 7 * u, 7 * u, 2.4 * u, 0, 2.4 * u, 0); ctx.fill();
                ctx.fillStyle = '#fff';
                roundRect(ctx, x + u, y + u, 5 * u, 5 * u, 1.5 * u, 0, 1.5 * u, 0); ctx.fill();
                ctx.fillStyle = '#000';
                roundRect(ctx, x + 2 * u, y + 2 * u, 3 * u, 3 * u, 1.0 * u, 0, 1.0 * u, 0); ctx.fill();
            }
            eye(0, 0); eye(n - 7, 0); eye(0, n - 7);

            // Logo sekolah di tengah
            if (logoImg) {
                const box = QR_PX * 0.2;
                const sc = Math.min(box / logoImg.width, box / logoImg.height);
                const w = logoImg.width * sc, h = logoImg.height * sc;
                ctx.drawImage(logoImg, (QR_PX - w) / 2, (QR_PX - h) / 2, w, h);
            }
            return canvas;
        }

        // Render ulang QR beresolusi tinggi hanya saat diunduh
        async function renderQRBlob(text) {
            await logoReady;
            const c = document.createElement('canvas');
            drawQRStyled(c, text, QR_DOWNLOAD);
            const blob = await new Promise(resolve => c.toBlob(resolve, 'image/png'));
            c.width = c.height = 0;
            return blob;
        }

        async function generateQR(data, canvasId) {
            try {
                const canvas = document.getElementById(canvasId);
                if (!canvas) { console.error('Canvas not found:', canvasId); return null; }
                await logoReady;
                if (typeof qrcode !== 'undefined') {
                    return drawQRStyled(canvas, data, QR_PREVIEW);
                }
                // Cadangan bila library qrcode-generator gagal dimuat (tanpa logo)
                if (typeof QRious !== 'undefined') {
                    new QRious({ element: canvas, value: data, size: 150, background: 'white', foreground: 'black' });
                    return canvas;
                }
                console.error('Tidak ada library QR yang tersedia');
                return null;
            } catch (err) {
                console.error('Error generating QR code:', err);
                return null;
            }
        }

        // ===== Pilihan generate: Semua / Per Kelas / Per Siswa (atau Guru) =====
        let mode = 'semua';
        let pickedId = '';
        let zipLabel = '';
        const $ = id => document.getElementById(id);
        const MODES = {
            siswa: [['semua', 'Semua Siswa'], ['kelas', 'Per Kelas'], ['nama', 'Per Siswa (Nama + Kelas)']],
            guru:  [['semua', 'Semua Guru'], ['nama', 'Per Guru']]
        };

        function initModePanel() {
            mode = 'semua'; pickedId = '';
            $('modeTabs').innerHTML = MODES[currentSection].map(m =>
                '<button type="button" class="mode-tab' + (m[0] === mode ? ' active' : '') + '" data-m="' + m[0] + '">' + m[1] + '</button>').join('');
            $('modeTabs').querySelectorAll('.mode-tab').forEach(b => b.addEventListener('click', () => setMode(b.dataset.m)));
            $('lblNama').textContent = currentSection === 'siswa' ? 'Nama Siswa' : 'Nama Guru';
            $('cariNama').value = ''; $('selKelas').value = '';
            applyMode();
        }
        function setMode(m) {
            mode = m; pickedId = ''; $('cariNama').value = '';
            $('modeTabs').querySelectorAll('.mode-tab').forEach(b => b.classList.toggle('active', b.dataset.m === m));
            applyMode();
        }
        function applyMode() {
            const siswa = currentSection === 'siswa';
            $('fldKelas').style.display = (siswa && (mode === 'kelas' || mode === 'nama')) ? '' : 'none';
            $('fldNama').style.display = (mode === 'nama') ? '' : 'none';
            $('suggest').style.display = 'none';
            updateCount();
        }
        function onKelasChange() { pickedId = ''; $('cariNama').value = ''; updateCount(); if (mode === 'nama') { $('cariNama').focus(); showSuggest(); } }

        function getSelection() {
            const data = currentSection === 'siswa' ? siswaData : guruData;
            if (mode === 'semua') return data;
            if (mode === 'kelas') { const k = $('selKelas').value; return k ? data.filter(s => s.kelas === k) : []; }
            return pickedId ? data.filter(s => s.id === pickedId) : [];
        }
        function updateCount() {
            const n = getSelection().length;
            const what = currentSection === 'siswa' ? 'siswa' : 'guru';
            let msg = n + ' QR ' + what + ' akan dibuat';
            if (mode === 'kelas' && !$('selKelas').value) msg = 'Pilih kelas terlebih dahulu';
            if (mode === 'nama' && !pickedId) msg = 'Cari lalu pilih nama ' + what + ' dari daftar';
            $('modeCount').textContent = msg;
        }

        // Pencarian nama (data sudah ada di halaman)
        let sItems = [], sIdx = -1;
        function esc(t) { const d = document.createElement('div'); d.textContent = t; return d.innerHTML; }
        function showSuggest() {
            const q = $('cariNama').value.trim().toLowerCase();
            const k = currentSection === 'siswa' ? $('selKelas').value : '';
            let pool = currentSection === 'siswa' ? siswaData : guruData;
            if (k) pool = pool.filter(s => s.kelas === k);
            if (!q && !k) { $('suggest').innerHTML = '<div class="empty">Ketik nama' + (currentSection === 'siswa' ? ' atau pilih kelas dulu' : '') + '</div>'; $('suggest').style.display = ''; sItems = []; return; }
            sItems = pool.filter(s => !q || s.nama.toLowerCase().includes(q)).slice(0, 12);
            sIdx = -1;
            $('suggest').innerHTML = sItems.length
                ? sItems.map((s, i) => '<div class="item" data-i="' + i + '"><span>' + esc(s.nama) + '</span><small>' + esc(currentSection === 'siswa' ? s.kelasNama : (s.mata_pelajaran || '')) + '</small></div>').join('')
                : '<div class="empty">Tidak ditemukan</div>';
            $('suggest').style.display = '';
        }
        function pickItem(it) {
            pickedId = it.id; $('cariNama').value = it.nama; $('suggest').style.display = 'none'; updateCount();
        }
        $('cariNama').addEventListener('input', () => { pickedId = ''; updateCount(); showSuggest(); });
        $('cariNama').addEventListener('focus', showSuggest);
        $('cariNama').addEventListener('keydown', e => {
            const els = $('suggest').querySelectorAll('.item');
            if (e.key === 'ArrowDown' && els.length) { e.preventDefault(); sIdx = (sIdx + 1) % els.length; }
            else if (e.key === 'ArrowUp' && els.length) { e.preventDefault(); sIdx = (sIdx - 1 + els.length) % els.length; }
            else if (e.key === 'Enter' && sIdx >= 0 && sItems[sIdx]) { e.preventDefault(); pickItem(sItems[sIdx]); return; }
            else if (e.key === 'Escape') { $('suggest').style.display = 'none'; return; }
            else return;
            els.forEach((el, i) => el.classList.toggle('active', i === sIdx));
        });
        $('suggest').addEventListener('mousedown', e => {
            const el = e.target.closest('.item');
            if (el) { e.preventDefault(); pickItem(sItems[+el.dataset.i]); }
        });
        document.addEventListener('click', e => { if (!e.target.closest('#fldNama')) $('suggest').style.display = 'none'; });

        async function generateAllQR() {
            const data = getSelection();
            const grid = document.getElementById(currentSection + '-grid');

            if (mode === 'kelas' && !$('selKelas').value) { alert('Pilih kelas terlebih dahulu.'); return; }
            if (mode === 'nama' && !pickedId) { alert('Cari lalu pilih nama dari daftar yang muncul.'); return; }
            if (data.length === 0) { alert('Tidak ada data untuk dibuat QR.'); return; }

            // Label untuk nama file ZIP
            const sect = currentSection.charAt(0).toUpperCase() + currentSection.slice(1);
            if (mode === 'kelas') zipLabel = sect + '_Kelas_' + (data[0].kelasNama || data[0].kelas).replace(/[^a-zA-Z0-9]/g, '_');
            else if (mode === 'nama') zipLabel = sect + '_' + data[0].nama.replace(/[^a-zA-Z0-9]/g, '_');
            else zipLabel = sect;

            document.getElementById('loading').classList.add('show');
            document.getElementById('progressContainer').classList.add('show');
            grid.innerHTML = '';
            generatedQRs = [];
            allQRsGenerated = false;
            document.getElementById('downloadAllBtn').disabled = true;

            const totalItems = data.length;
            let processedItems = 0;

            for (const item of data) {
                const qrItem = document.createElement('div');
                qrItem.className = 'qr-item';
                const canvasId = currentSection + '-qr-' + item.id.replace(/[^a-zA-Z0-9]/g, '');
                const safeNama = item.nama.replace(/'/g, "\\'");

                qrItem.innerHTML = `
                    <div class="qr-name">${esc(item.nama)}</div>
                    <div class="qr-id">${currentSection === 'siswa' ? 'NIK' : 'NIP'}: ${esc(item.id)}</div>
                    ${currentSection === 'siswa' ? '<div class="qr-id" style="margin-top:-10px;">Kelas: ' + esc(item.kelasNama || '-') + '</div>' : ''}
                    <canvas id="${canvasId}" class="qr-canvas"></canvas>
                    <button class="btn-download" onclick="downloadSingleQR('${canvasId}', '${safeNama}', '${item.id.replace(/'/g, "\\'")}')">
                        <i class="fas fa-download"></i> Download
                    </button>
                `;
                grid.appendChild(qrItem);
                await new Promise(resolve => setTimeout(resolve, 0));

                const canvas = await generateQR(item.id, canvasId);
                if (canvas) generatedQRs.push({ canvas: canvas, name: item.nama, id: item.id });

                processedItems++;
                const progress = Math.round((processedItems / totalItems) * 100);
                document.getElementById('progressBar').style.width = progress + '%';
                document.getElementById('progressText').textContent = progress + '%';
                if (processedItems % 10 === 0) await new Promise(resolve => setTimeout(resolve, 0));
            }

            document.getElementById('loading').classList.remove('show');
            document.getElementById('progressContainer').classList.remove('show');
            allQRsGenerated = true;
            document.getElementById('downloadAllBtn').disabled = false;
        }

        // Uji cepat: satu QR contoh
        async function testQR() {
            const testGrid = document.getElementById(currentSection + '-grid');
            testGrid.innerHTML = `
                <div class="qr-item">
                    <div class="qr-name">Test QR</div>
                    <div class="qr-id">ID: 123456789012345</div>
                    <canvas id="test-canvas" class="qr-canvas"></canvas>
                </div>`;
            const c = await generateQR('123456789012345', 'test-canvas');
            if (!c) alert('QR Code libraries not loaded properly');
        }

        async function downloadSingleQR(canvasId, name, id) {
            const blob = await renderQRBlob(id);
            const fileName = `QR_${currentSection}_${name.replace(/[^a-zA-Z0-9]/g, '_')}_${id.replace(/[^a-zA-Z0-9]/g, '_')}.png`;
            saveAs(blob, fileName);
        }

        async function downloadAllQR() {
            if (!allQRsGenerated || generatedQRs.length === 0) {
                alert('Please generate QR codes first!');
                return;
            }

            const zip = new JSZip();
            const folder = zip.folder(`QR_Codes_${zipLabel || (currentSection.charAt(0).toUpperCase() + currentSection.slice(1))}`);

            // Show loading
            document.getElementById('loading').classList.add('show');

            for (const qr of generatedQRs) {
                try {
                    const blob = await renderQRBlob(qr.id);
                    
                    const fileName = `QR_${currentSection}_${qr.name.replace(/[^a-zA-Z0-9]/g, '_')}_${qr.id.replace(/[^a-zA-Z0-9]/g, '_')}.png`;
                    folder.file(fileName, blob);
                } catch (err) {
                    console.error('Error processing QR:', err);
                }
            }

            try {
                const content = await zip.generateAsync({type: 'blob'});
                const fileName = `QR_Codes_${zipLabel || (currentSection.charAt(0).toUpperCase() + currentSection.slice(1))}_${new Date().toISOString().split('T')[0]}.zip`;
                saveAs(content, fileName);
            } catch (err) {
                console.error('Error creating zip:', err);
                alert('Error creating download file. Please try again.');
            }

            // Hide loading
            document.getElementById('loading').classList.remove('show');
        }

        initModePanel();
    </script>
</body>

</html>
