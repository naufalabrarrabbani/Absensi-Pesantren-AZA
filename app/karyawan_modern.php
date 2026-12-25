<?php
include '../include/koneksi.php';
// memulai session

session_start();
error_reporting(0);
/**
 * Jika Tidak login atau sudah login tapi bukan sebagai admin
 * maka akan dibawa kembali kehalaman login atau menuju halaman yang seharusnya.
 */
if ( !isset($_SESSION['level'])) {
	header('location:../login.php');
	exit();
}

// Query untuk data siswa
$s_karyawan = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * from karyawan");
$t_karyawan = mysqli_num_rows($s_karyawan);

$d_aplikasi = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * from aplikasi"));
?>
<!doctype html>
<html lang="en">

<head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-1BmE4kWBq78iYhFldvKuhfTAU6auU8tT94WrHftjDbrCEXSU1oBoqyl2QvZ6jIW3" crossorigin="anonymous">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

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
        aside #toggle-navbar {
            margin-left: 20px;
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

        .col-navbar {
            transition: 1s;
        }

        .nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            padding: 50px 14px 24px 14px;
        }
        @media (min-width: 768px) {
            .nav {
                flex-wrap: nowrap;
            }
        }
        @media (min-width: 1200px) {
            .nav {
                padding: 50px 64px 24px 0px;
            }
        }
        .nav .btn-notif {
            width: 46px;
            height: 46px;
            background: #fff;
            border-radius: 50%;
            margin-left: 20px;
        }
        .nav .btn-notif i {
            font-size: 20px;
            color: #121F3E;
        }
        @media (min-width: 992px) {
            .nav .btn-notif {
                width: 52px;
                height: 52px;
            }
        }

        .nav-title {
            font-weight: 600;
            font-size: 32px;
            line-height: 48px;
            color: #121F3E;
        }
        
        .nav-input-container {
            width: 100%;
        }
        @media (min-width: 768px) {
            .nav-input-container {
                width: auto;
            }
        }
        
        .nav-input-group {
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 46px;
            padding: 0 18px;
            width: 100%;
            background: #fff;
            border-radius: 100px;
        }
        .nav-input-group .btn-nav-input {
            width: auto;
        }
        @media (min-width: 768px) {
            .nav-input-group {
                width: 400px !important;
            }
        }
        @media (min-width: 992px) {
            .nav-input-group {
                width: 400px;
            }
        }
        @media (min-width: 1200px) {
            .nav-input-group {
                width: 500px;
            }
        }
        
        .nav-input {
            display: flex;
            justify-content: flex-start;
            align-items: center;
            font-style: italic;
            font-weight: 300;
            font-size: 12px;
            line-height: 18px;
            color: #ABB3C4;
            width: 100%;
            border: none;
            outline: none;
        }
        @media (min-width: 576px) {
            .nav-input {
                font-weight: 300;
                font-size: 16px;
                line-height: 24px;
            }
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
        .content-title:first-of-type {
            margin-top: 5px;
        }
        .content-desc {
            font-weight: 400;
            font-size: 16px;
            line-height: 24px;
            color: #ABB3C4;
        }

        .modern-card {
            background: #fff;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            margin-bottom: 20px;
        }
        
        .modern-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 40px rgba(0, 0, 0, 0.1);
        }

        .modern-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .modern-table th {
            background: #f8f9fa;
            color: #121F3E;
            font-weight: 600;
            padding: 15px;
            text-align: left;
            border: none;
            font-size: 14px;
        }
        
        .modern-table td {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
            color: #121F3E;
            vertical-align: middle;
        }
        
        .modern-table tr:hover {
            background: #f8f9fa;
        }

        .btn-modern {
            padding: 8px 16px;
            border-radius: 8px;
            border: none;
            font-weight: 500;
            font-size: 12px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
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
        
        .btn-modern:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .student-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #f0f0f0;
        }

        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-active {
            background: #E8F5E8;
            color: #4CAF50;
        }
        
        .status-inactive {
            background: #FFEBEE;
            color: #F44336;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
            justify-content: center;
            align-items: center;
        }

        .action-buttons .btn-modern {
            min-width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            white-space: nowrap;
        }

        .action-buttons .btn-modern i {
            font-size: 14px;
            line-height: 1;
        }

        .modal-modern {
            border-radius: 20px;
            border: none;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
        }

        .modal-modern .modal-header {
            background: linear-gradient(135deg, #4640DE 0%, #5a52e8 100%);
            color: white;
            border-radius: 20px 20px 0 0;
            padding: 20px 30px;
            border: none;
        }

        .modal-modern .modal-title {
            font-weight: 600;
            font-size: 20px;
        }

        .modal-modern .modal-body {
            padding: 30px;
        }

        .modal-modern .modal-footer {
            padding: 20px 30px;
            border: none;
            border-radius: 0 0 20px 20px;
        }

        .form-modern {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #E0E0E0;
            border-radius: 12px;
            background: white;
            color: #121F3E;
            font-weight: 500;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .form-modern:focus {
            outline: none;
            border-color: #4640DE;
            box-shadow: 0 0 0 3px rgba(70, 64, 222, 0.1);
        }

        .form-label-modern {
            font-weight: 500;
            color: #121F3E;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-group-modern {
            margin-bottom: 20px;
        }

        .btn-close-modern {
            background: none;
            border: none;
            color: white;
            font-size: 20px;
            opacity: 0.8;
        }

        .btn-close-modern:hover {
            opacity: 1;
            color: white;
        }

        .file-upload-area {
            border: 2px dashed #E0E0E0;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .file-upload-area:hover {
            border-color: #4640DE;
            background: rgba(70, 64, 222, 0.02);
        }

        .file-upload-area.dragover {
            border-color: #4640DE;
            background: rgba(70, 64, 222, 0.05);
        }

        #filePreview {
            max-width: 100px;
            max-height: 100px;
            border-radius: 8px;
            margin-top: 10px;
        }

        /* Search Enhancement Styles */
        .search-highlight {
            background: #fff3cd !important;
            padding: 2px 4px;
            border-radius: 3px;
            font-weight: 600;
        }

        .nav-input-group .btn-nav-input {
            transition: all 0.3s ease;
        }

        .nav-input-group .btn-nav-input:hover {
            background: rgba(70, 64, 222, 0.1);
            border-radius: 50%;
        }

        #searchResults, #searchResultsMapel {
            font-size: 12px;
            margin-top: 5px;
            font-style: italic;
        }

        /* No results message */
        .no-results {
            text-align: center;
            padding: 40px 20px;
            color: #ABB3C4;
            font-style: italic;
        }

        .no-results i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }
    </style>

    <title><?= $d_aplikasi['nama_aplikasi']; ?> - Data Siswa</title>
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

                <a href="karyawan_modern.php" class="sidebar-item active" onclick="toggleActive(this)">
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

                <a href="generate_qr.php" class="sidebar-item" onclick="toggleActive(this)">
                    <i class="fas fa-qrcode"></i>
                    <span>Generate QR</span>
                </a>

                <h5 class="sidebar-title">Master Data</h5>

                <a href="kelas_modern.php" class="sidebar-item" onclick="toggleActive(this)">
                    <i class="fas fa-school"></i>
                    <span>Kelas</span>
                </a>
                <a href="mata_pelajaran_modern.php" class="sidebar-item" onclick="toggleActive(this)">
                    <i class="fas fa-book"></i>
                    <span>Mata Pelajaran</span>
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
                        <h2 class="nav-title">Data Siswa</h2>
                    </div>
                    <button class="btn-notif d-block d-md-none">
                        <i class="fas fa-bell"></i>
                    </button>
                </div>

                <div class="d-flex justify-content-between align-items-center nav-input-container">
                    <div class="nav-input-group">
                        <input type="text" class="nav-input" placeholder="Cari siswa (NISN, nama, kelas, telepon)..." id="searchInput" onkeyup="searchStudents()">
                        <button class="btn-nav-input" onclick="clearSearch()" id="clearSearchBtn" style="display: none;">
                            <i class="fas fa-times" style="color: #ABB3C4;"></i>
                        </button>
                        <button class="btn-nav-input">
                            <i class="fas fa-search" style="color: #ABB3C4;"></i>
                        </button>
                    </div>

                    <button class="btn-notif d-none d-md-block">
                        <i class="fas fa-bell"></i>
                    </button>
                </div>
            </div>

            <div class="content">
                <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-radius: 12px; border: none; background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%); color: white;">
                    <i class="fas fa-check-circle me-2"></i>
                    <strong>Berhasil!</strong> <?= base64_decode($_GET['success']); ?>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php endif; ?>

                <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: 12px; border: none; background: linear-gradient(135deg, #F44336 0%, #e53935 100%); color: white;">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Error!</strong> <?= base64_decode($_GET['error']); ?>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php endif; ?>

                <!-- Navigation Tabs -->
                <ul class="nav nav-pills mb-4" id="mainTabs" role="tablist" style="background: rgba(255,255,255,0.1); padding: 8px; border-radius: 50px; display: inline-flex;">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="siswa-tab" data-bs-toggle="pill" data-bs-target="#siswa" type="button" role="tab" style="border-radius: 25px; padding: 12px 24px; margin: 0 4px; font-weight: 500; border: none; transition: all 0.3s ease;">
                            <i class="fas fa-users me-2"></i>Daftar Siswa
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="mata-pelajaran-tab" data-bs-toggle="pill" data-bs-target="#mata-pelajaran" type="button" role="tab" style="border-radius: 25px; padding: 12px 24px; margin: 0 4px; font-weight: 500; border: none; transition: all 0.3s ease;">
                            <i class="fas fa-book-open me-2"></i>Master Data Mata Pelajaran
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="mainTabContent">
                    <!-- Tab Daftar Siswa -->
                    <div class="tab-pane fade show active" id="siswa" role="tabpanel">
                        <div class="row">
                            <div class="col-12">
                                <div class="modern-card">
                                    <div class="d-flex justify-content-between align-items-center mb-4">
                                        <div>
                                            <h3 class="content-title mb-0">Daftar Siswa</h3>
                                            <p class="content-desc mb-0">Kelola data siswa di sistem absensi</p>
                                            <small id="searchResults" class="text-muted" style="display: none;">
                                                <i class="fas fa-search me-1"></i>
                                                <span id="searchResultsText"></span>
                                            </small>
                                        </div>
                                        <a href="#" class="btn-modern primary" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                                            <i class="fas fa-plus"></i>
                                            Tambah Siswa
                                        </a>
                                    </div>

                            <div class="table-responsive">
                                <table class="modern-table">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Foto</th>
                                            <th>NISN</th>
                                            <th>Nama</th>
                                            <th>Kelas</th>
                                            <th>Status</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $no = 1;
                                        $students = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM karyawan ORDER BY nama ASC");
                                        while ($student = mysqli_fetch_array($students)) {
                                            $status = ($student['end_date'] > date('Y-m-d')) ? 'active' : 'inactive';
                                        ?>
                                        <tr>
                                            <td><?= $no++; ?></td>
                                            <td>
                                                <img src="images/<?= $student['foto'] ?: 'default-avatar.png'; ?>" 
                                                     alt="<?= $student['nama']; ?>" 
                                                     class="student-avatar"
                                                     onerror="this.src='images/default-avatar.png'">
                                            </td>
                                            <td><?= $student['nik']; ?></td>
                                            <td>
                                                <strong><?= $student['nama']; ?></strong>
                                                <br>
                                                <small class="text-muted"><?= $student['no_telp']; ?></small>
                                            </td>
                                            <td>
                                                <?php
                                                // Ambil nama kelas dari tabel kelas berdasarkan kode_kelas
                                                $kelas_info = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT nama_kelas, kode_kelas FROM kelas WHERE kode_kelas = '{$student['job_title']}'"));
                                                if ($kelas_info) {
                                                    echo $kelas_info['nama_kelas'] . ' (' . $kelas_info['kode_kelas'] . ')';
                                                } else {
                                                    echo $student['job_title']; // fallback jika tidak ditemukan
                                                }
                                                ?>
                                            </td>
                                            <td>
                                                <span class="status-badge <?= $status == 'active' ? 'status-active' : 'status-inactive'; ?>">
                                                    <?= $status == 'active' ? 'Aktif' : 'Tidak Aktif'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <button onclick="showStudentDetail('<?= $student['id']; ?>')" class="btn-modern primary">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <a href="karyawan_edit_modern.php?id=<?= $student['nik']; ?>" class="btn-modern warning">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="controller/karyawan_hapus.php?id=<?= $student['id']; ?>" class="btn-modern danger" onclick="return confirm('Yakin ingin menghapus siswa <?= $student['nama']; ?>?')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- End Tab Daftar Siswa -->

            <!-- Tab Master Data Mata Pelajaran -->
            <div class="tab-pane fade" id="mata-pelajaran" role="tabpanel">
                <!-- Add Form Card -->
                <div class="modern-card mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h3 class="content-title mb-0">Tambah Mata Pelajaran</h3>
                            <p class="content-desc mb-0">Kelola master data mata pelajaran</p>
                        </div>
                    </div>
                    <form action="controller/mata_pelajaran_simpan.php" method="POST" id="addMapelForm">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="kode_mapel" class="form-label">
                                        <i class="fas fa-code me-1"></i>
                                        Kode Mata Pelajaran
                                    </label>
                                    <input type="text" class="form-control" id="kode_mapel" name="kode_mapel" 
                                           placeholder="Contoh: MTK, IPA, IPS" maxlength="10" required 
                                           style="border-radius: 10px; padding: 12px;">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nama_mapel" class="form-label">
                                        <i class="fas fa-book me-1"></i>
                                        Nama Mata Pelajaran
                                    </label>
                                    <input type="text" class="form-control" id="nama_mapel" name="nama_mapel" 
                                           placeholder="Contoh: Matematika, Ilmu Pengetahuan Alam" maxlength="100" required
                                           style="border-radius: 10px; padding: 12px;">
                                </div>
                            </div>
                        </div>
                        <div class="text-end">
                            <button type="reset" class="btn-modern secondary me-2">
                                <i class="fas fa-undo me-1"></i>Reset
                            </button>
                            <button type="submit" class="btn-modern primary">
                                <i class="fas fa-save me-1"></i>Simpan
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Data Table Card -->
                <div class="modern-card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h3 class="content-title mb-0">Daftar Mata Pelajaran</h3>
                            <p class="content-desc mb-0">Semua mata pelajaran yang tersedia</p>
                            <small id="searchResultsMapel" class="text-muted" style="display: none;">
                                <i class="fas fa-search me-1"></i>
                                <span id="searchResultsMapelText"></span>
                            </small>
                        </div>
                        <div class="nav-input-group" style="width: 300px;">
                            <input type="text" class="nav-input" placeholder="Cari mata pelajaran..." id="searchMapelInput" onkeyup="searchMapel()">
                            <button class="btn-nav-input" onclick="clearMapelSearch()" id="clearMapelSearchBtn" style="display: none;">
                                <i class="fas fa-times" style="color: #ABB3C4;"></i>
                            </button>
                            <button class="btn-nav-input">
                                <i class="fas fa-search" style="color: #ABB3C4;"></i>
                            </button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="modern-table" id="mapelTable">
                            <thead>
                                <tr>
                                    <th width="5%">#</th>
                                    <th width="20%">Kode</th>
                                    <th width="55%">Nama Mata Pelajaran</th>
                                    <th width="20%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $no = 1;
                                $query = "SELECT * FROM mata_pelajaran ORDER BY kode_mapel ASC";
                                $result = mysqli_query($GLOBALS["___mysqli_ston"], $query);
                                
                                if (mysqli_num_rows($result) > 0) {
                                    while ($row = mysqli_fetch_array($result)) {
                                        echo "<tr>";
                                        echo "<td>" . $no++ . "</td>";
                                        echo "<td><span class='status-badge status-active'>" . htmlspecialchars($row['kode_mapel']) . "</span></td>";
                                        echo "<td>" . htmlspecialchars($row['nama_mapel']) . "</td>";
                                        echo "<td>";
                                        echo "<div class='action-buttons'>";
                                        echo "<button class='btn-modern warning' onclick='editMapel(" . $row['id'] . ", \"" . htmlspecialchars($row['kode_mapel']) . "\", \"" . htmlspecialchars($row['nama_mapel']) . "\")'>";
                                        echo "<i class='fas fa-edit'></i>";
                                        echo "</button>";
                                        echo "<button class='btn-modern danger' onclick='deleteMapel(" . $row['id'] . ", \"" . htmlspecialchars($row['nama_mapel']) . "\")'>";
                                        echo "<i class='fas fa-trash'></i>";
                                        echo "</button>";
                                        echo "</div>";
                                        echo "</td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='4' class='text-center'>Belum ada data mata pelajaran</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <!-- End Tab Master Data Mata Pelajaran -->
        </div>
        <!-- End Tab Content -->
            </div>
        </div>
    </div>

    <!-- Add Student Modal -->
    <div class="modal fade" id="addStudentModal" tabindex="-1" aria-labelledby="addStudentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content modal-modern">
                <div class="modal-header">
                    <h5 class="modal-title" id="addStudentModalLabel">
                        <i class="fas fa-user-plus me-2"></i>
                        Tambah Siswa Baru
                    </h5>
                    <button type="button" class="btn-close-modern" data-bs-dismiss="modal" aria-label="Close">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <form action="controller/karyawan_simpan.php" method="POST" enctype="multipart/form-data" id="addStudentForm">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group-modern">
                                    <label for="nik" class="form-label-modern">
                                        <i class="fas fa-id-card me-1"></i>
                                        NISN
                                    </label>
                                    <input type="text" class="form-modern" id="nik" name="nik" placeholder="Masukkan NISN" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group-modern">
                                    <label for="nama" class="form-label-modern">
                                        <i class="fas fa-user me-1"></i>
                                        Nama Lengkap
                                    </label>
                                    <input type="text" class="form-modern" id="nama" name="nama" placeholder="Masukkan nama lengkap" required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group-modern">
                                    <label for="job_title" class="form-label-modern">
                                        <i class="fas fa-graduation-cap me-1"></i>
                                        Kelas
                                    </label>
                                    <select class="form-modern" id="job_title" name="job_title" required>
                                        <option value="">-- Pilih Kelas --</option>
                                        <?php
                                        $sql_kelas = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM kelas WHERE status='aktif' ORDER BY tingkat ASC, kode_kelas ASC");
                                        if($sql_kelas && mysqli_num_rows($sql_kelas) > 0){
                                            while($d_kelas = mysqli_fetch_assoc($sql_kelas)){
                                                echo '<option value="'.$d_kelas['kode_kelas'].'">'.$d_kelas['nama_kelas'].' ('.$d_kelas['kode_kelas'].')</option>';
                                            }
                                        } else {
                                            echo '<option value="">-- Belum ada kelas aktif tersedia --</option>';
                                            echo '<option value="">-- Silakan tambahkan kelas di Master Data > Kelas --</option>';
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group-modern">
                                    <label for="jenis_kelamin" class="form-label-modern">
                                        <i class="fas fa-venus-mars me-1"></i>
                                        Jenis Kelamin
                                    </label>
                                    <select class="form-modern" id="jenis_kelamin" name="jenis_kelamin" required>
                                        <option value="">-- Pilih Jenis Kelamin --</option>
                                        <option value="Laki-laki">Laki-laki</option>
                                        <option value="Perempuan">Perempuan</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group-modern">
                                    <label for="start_date" class="form-label-modern">
                                        <i class="fas fa-calendar-alt me-1"></i>
                                        Tanggal Mulai
                                    </label>
                                    <input type="date" class="form-modern" id="start_date" name="start_date" value="<?= date('Y-m-d'); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group-modern">
                                    <label for="end_date" class="form-label-modern">
                                        <i class="fas fa-calendar-check me-1"></i>
                                        Tanggal Selesai
                                    </label>
                                    <input type="date" class="form-modern" id="end_date" name="end_date" value="<?= date('Y-m-d', strtotime('+1 year')); ?>" required>
                                </div>
                            </div>
                        </div>

                        <div class="form-group-modern">
                            <label for="file" class="form-label-modern">
                                <i class="fas fa-camera me-1"></i>
                                Foto Siswa
                            </label>
                            <div class="file-upload-area" onclick="document.getElementById('file').click()">
                                <i class="fas fa-cloud-upload-alt" style="font-size: 32px; color: #ABB3C4; margin-bottom: 10px;"></i>
                                <p class="mb-0" style="color: #ABB3C4;">Klik untuk upload foto atau drag & drop</p>
                                <p class="mb-0" style="color: #ABB3C4; font-size: 12px;">Format: JPG, PNG, GIF (Max: 2MB)</p>
                                <img id="filePreview" style="display: none;">
                            </div>
                            <input type="file" class="d-none" id="file" name="file" accept="image/*" onchange="previewFile()">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-modern" style="background: #6c757d; color: white;" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i>
                            Batal
                        </button>
                        <button type="submit" class="btn-modern success">
                            <i class="fas fa-save me-1"></i>
                            Simpan Siswa
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-ka7Sk0Gln4gmtz2MlQnikT1wXgYsOg+OMhuP+IlRH9sENBO0LRn5q+8nbTov4+1p" crossorigin="anonymous"></script>

    <script>
        const navbar = document.querySelector('.col-navbar')
        const cover = document.querySelector('.screen-cover')
        const sidebar_items = document.querySelectorAll('.sidebar-item')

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

        // File preview function
        function previewFile() {
            const file = document.getElementById('file').files[0];
            const preview = document.getElementById('filePreview');
            const uploadArea = document.querySelector('.file-upload-area');
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                    uploadArea.innerHTML = `
                        <img src="${e.target.result}" style="max-width: 100px; max-height: 100px; border-radius: 8px;">
                        <p class="mb-0 mt-2" style="color: #4640DE; font-weight: 500;">${file.name}</p>
                        <p class="mb-0" style="color: #ABB3C4; font-size: 12px;">Klik untuk ganti foto</p>
                    `;
                }
                reader.readAsDataURL(file);
            }
        }

        // Drag and drop functionality
        const fileUploadArea = document.querySelector('.file-upload-area');
        const fileInput = document.getElementById('file');

        fileUploadArea.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.classList.add('dragover');
        });

        fileUploadArea.addEventListener('dragleave', function(e) {
            e.preventDefault();
            this.classList.remove('dragover');
        });

        fileUploadArea.addEventListener('drop', function(e) {
            e.preventDefault();
            this.classList.remove('dragover');
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                fileInput.files = files;
                previewFile();
            }
        });

        // Form validation
        document.getElementById('addStudentForm').addEventListener('submit', function(e) {
            const nik = document.getElementById('nik').value;
            const nama = document.getElementById('nama').value;
            const job_title = document.getElementById('job_title').value;
            
            if (!nik || !nama || !job_title) {
                e.preventDefault();
                alert('Mohon lengkapi data NISN, Nama, dan Kelas');
                return false;
            }
            
            // Validate NISN format (hanya angka)
            if (!/^\d+$/.test(nik)) {
                e.preventDefault();
                alert('NISN harus berupa angka');
                return false;
            }
        });

        // Auto-fill end date when start date changes
        document.getElementById('start_date').addEventListener('change', function() {
            const startDate = new Date(this.value);
            const endDate = new Date(startDate);
            endDate.setFullYear(endDate.getFullYear() + 1);
            
            document.getElementById('end_date').value = endDate.toISOString().split('T')[0];
        });

        // Enhanced Search functionality for Students
        function searchStudents() {
            const input = document.getElementById('searchInput');
            const filter = input.value.toLowerCase().trim();
            const table = document.querySelector('.modern-table tbody');
            const rows = table.querySelectorAll('tr');
            const clearBtn = document.getElementById('clearSearchBtn');
            const searchResults = document.getElementById('searchResults');
            const searchResultsText = document.getElementById('searchResultsText');
            
            let visibleCount = 0;
            let totalCount = rows.length;

            // Show/hide clear button
            if (filter.length > 0) {
                clearBtn.style.display = 'block';
                searchResults.style.display = 'block';
            } else {
                clearBtn.style.display = 'none';
                searchResults.style.display = 'none';
            }

            rows.forEach(row => {
                const cells = row.querySelectorAll('td');
                let found = false;
                
                if (filter === '') {
                    found = true;
                } else {
                    // Search in specific columns only: NISN (index 2), Name (index 3), Class (index 4)
                    let searchableText = '';
                    
                    // NISN
                    if (cells[2]) {
                        searchableText += ' ' + cells[2].textContent.toLowerCase();
                    }
                    
                    // Name and phone (in index 3)
                    if (cells[3]) {
                        searchableText += ' ' + cells[3].textContent.toLowerCase();
                    }
                    
                    // Class
                    if (cells[4]) {
                        searchableText += ' ' + cells[4].textContent.toLowerCase();
                    }
                    
                    found = searchableText.includes(filter);
                }
                
                if (found) {
                    row.style.display = '';
                    visibleCount++;
                    
                    // Highlight search terms only if there's a filter
                    if (filter.length > 0) {
                        highlightSearchTerm(row, filter);
                    } else {
                        removeHighlight(row);
                    }
                } else {
                    row.style.display = 'none';
                    removeHighlight(row); // Remove any existing highlights
                }
            });

            // Update search results text
            if (filter.length > 0) {
                if (visibleCount === 0) {
                    searchResultsText.textContent = `Tidak ada hasil untuk "${filter}"`;
                    searchResultsText.style.color = '#F44336';
                } else if (visibleCount === totalCount) {
                    searchResultsText.textContent = `Menampilkan semua ${totalCount} siswa`;
                    searchResultsText.style.color = '#4CAF50';
                } else {
                    searchResultsText.textContent = `Ditemukan ${visibleCount} dari ${totalCount} siswa`;
                    searchResultsText.style.color = '#4640DE';
                }
            }
        }

        // Clear search function
        function clearSearch() {
            document.getElementById('searchInput').value = '';
            searchStudents();
            document.getElementById('searchInput').focus();
        }

        // Enhanced Search functionality for Mata Pelajaran
        function searchMapel() {
            const input = document.getElementById('searchMapelInput');
            const filter = input.value.toLowerCase().trim();
            const table = document.getElementById('mapelTable').querySelector('tbody');
            const rows = table.querySelectorAll('tr');
            const clearBtn = document.getElementById('clearMapelSearchBtn');
            const searchResults = document.getElementById('searchResultsMapel');
            const searchResultsText = document.getElementById('searchResultsMapelText');
            
            let visibleCount = 0;
            let totalCount = rows.length;

            // Show/hide clear button
            if (filter.length > 0) {
                clearBtn.style.display = 'block';
                searchResults.style.display = 'block';
            } else {
                clearBtn.style.display = 'none';
                searchResults.style.display = 'none';
            }

            rows.forEach(row => {
                const cells = row.querySelectorAll('td');
                let found = false;
                
                if (filter === '') {
                    found = true;
                } else {
                    // Search in Kode (index 1) and Nama Mata Pelajaran (index 2)
                    const searchableText = [
                        cells[1] ? cells[1].textContent.toLowerCase() : '', // Kode
                        cells[2] ? cells[2].textContent.toLowerCase() : ''  // Nama
                    ].join(' ');
                    
                    found = searchableText.includes(filter);
                }
                
                if (found) {
                    row.style.display = '';
                    visibleCount++;
                    
                    // Highlight search terms
                    if (filter.length > 0) {
                        highlightSearchTerm(row, filter);
                    } else {
                        removeHighlight(row);
                    }
                } else {
                    row.style.display = 'none';
                }
            });

            // Update search results text
            if (filter.length > 0) {
                if (visibleCount === 0) {
                    searchResultsText.textContent = `Tidak ada mata pelajaran untuk "${filter}"`;
                    searchResultsText.style.color = '#F44336';
                } else if (visibleCount === totalCount) {
                    searchResultsText.textContent = `Menampilkan semua ${totalCount} mata pelajaran`;
                    searchResultsText.style.color = '#4CAF50';
                } else {
                    searchResultsText.textContent = `Ditemukan ${visibleCount} dari ${totalCount} mata pelajaran`;
                    searchResultsText.style.color = '#4640DE';
                }
            }
        }

        // Clear mata pelajaran search
        function clearMapelSearch() {
            document.getElementById('searchMapelInput').value = '';
            searchMapel();
            document.getElementById('searchMapelInput').focus();
        }

        // Highlight search terms
        function highlightSearchTerm(row, searchTerm) {
            const cells = row.querySelectorAll('td');
            cells.forEach((cell, index) => {
                // Skip action buttons column (last column) and photo column (index 1)
                if (index === cells.length - 1 || index === 1) {
                    return;
                }
                
                if (cell.dataset.originalText === undefined) {
                    cell.dataset.originalText = cell.innerHTML;
                }
                
                const originalText = cell.dataset.originalText;
                // Only highlight text content, avoid HTML tags
                const textContent = cell.textContent || cell.innerText || '';
                const regex = new RegExp(`(${escapeRegExp(searchTerm)})`, 'gi');
                
                if (textContent.toLowerCase().includes(searchTerm.toLowerCase())) {
                    const highlightedText = originalText.replace(regex, '<mark style="background: #fff3cd; padding: 2px 4px; border-radius: 3px; font-weight: 600;">$1</mark>');
                    cell.innerHTML = highlightedText;
                }
            });
        }

        // Remove highlight
        function removeHighlight(row) {
            const cells = row.querySelectorAll('td');
            cells.forEach((cell, index) => {
                // Skip action buttons column and photo column
                if (index === cells.length - 1 || index === 1) {
                    return;
                }
                
                if (cell.dataset.originalText !== undefined) {
                    cell.innerHTML = cell.dataset.originalText;
                }
            });
        }

        // Escape special regex characters
        function escapeRegExp(string) {
            return string.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        }

        // Search on Enter key press
        document.addEventListener('DOMContentLoaded', function() {
            // Student search
            document.getElementById('searchInput').addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    this.blur(); // Remove focus to trigger any onblur events
                }
            });

            // Mata pelajaran search
            document.getElementById('searchMapelInput').addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    this.blur(); // Remove focus to trigger any onblur events
                }
            });

            // Add escape key to clear search
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    const activeElement = document.activeElement;
                    if (activeElement.id === 'searchInput') {
                        clearSearch();
                    } else if (activeElement.id === 'searchMapelInput') {
                        clearMapelSearch();
                    }
                }
            });
        });

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                if (alert) {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }
            });
        }, 5000);

        // Student Detail Modal Function
        function showStudentDetail(studentId) {
            // Fetch student data via AJAX
            fetch(`controller/get_student_detail.php?id=${studentId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const student = data.student;
                        
                        // Format dates
                        const startDate = student.start_date ? new Date(student.start_date).toLocaleDateString('id-ID') : '-';
                        const endDate = student.end_date ? new Date(student.end_date).toLocaleDateString('id-ID') : '-';
                        
                        // Format status
                        const status = student.end_date && new Date(student.end_date) > new Date() ? 'Aktif' : 'Tidak Aktif';
                        const statusClass = status === 'Aktif' ? 'status-active' : 'status-inactive';
                        
                        // Populate modal with student data
                        document.getElementById('studentDetailModal').innerHTML = `
                            <div class="modal-dialog modal-lg modal-dialog-centered">
                                <div class="modal-content" style="border-radius: 20px; border: none;">
                                    <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 20px 20px 0 0;">
                                        <h5 class="modal-title" style="font-weight: 600;">
                                            <i class="fas fa-user-graduate me-2"></i>Detail Siswa
                                        </h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body" style="padding: 30px;">
                                        <div class="row">
                                            <div class="col-md-4 text-center mb-4">
                                                <img src="images/${student.foto || 'default-avatar.png'}" 
                                                     alt="${student.nama}" 
                                                     style="width: 150px; height: 150px; border-radius: 50%; object-fit: cover; border: 4px solid #667eea; box-shadow: 0 10px 30px rgba(0,0,0,0.1);"
                                                     onerror="this.src='images/default-avatar.png'">
                                                <h4 style="margin-top: 20px; color: #2c3e50; font-weight: 600;">${student.nama}</h4>
                                                <p style="color: #7f8c8d; margin: 0;">NISN: ${student.nik}</p>
                                                <span class="status-badge ${statusClass}" style="margin-top: 10px; display: inline-block;">${status}</span>
                                            </div>
                                            <div class="col-md-8">
                                                <div class="row g-3">
                                                    <div class="col-sm-6">
                                                        <div class="detail-item">
                                                            <label style="font-weight: 600; color: #2c3e50; font-size: 14px;">NISN</label>
                                                            <p style="margin: 5px 0 0 0; color: #34495e; font-size: 16px;">${student.nik}</p>
                                                        </div>
                                                    </div>
                                                    <div class="col-sm-6">
                                                        <div class="detail-item">
                                                            <label style="font-weight: 600; color: #2c3e50; font-size: 14px;">Kelas</label>
                                                            <p style="margin: 5px 0 0 0; color: #34495e; font-size: 16px;">${student.formatted_class || student.job_title || '-'}</p>
                                                        </div>
                                                    </div>
                                                    <div class="col-sm-6">
                                                        <div class="detail-item">
                                                            <label style="font-weight: 600; color: #2c3e50; font-size: 14px;">Jenis Kelamin</label>
                                                            <p style="margin: 5px 0 0 0; color: #34495e; font-size: 16px;">${student.jenis_kelamin || '-'}</p>
                                                        </div>
                                                    </div>
                                                    <div class="col-sm-6">
                                                        <div class="detail-item">
                                                            <label style="font-weight: 600; color: #2c3e50; font-size: 14px;">No. Telepon</label>
                                                            <p style="margin: 5px 0 0 0; color: #34495e; font-size: 16px;">${student.no_telp || '-'}</p>
                                                        </div>
                                                    </div>
                                                    <div class="col-sm-6">
                                                        <div class="detail-item">
                                                            <label style="font-weight: 600; color: #2c3e50; font-size: 14px;">Tanggal Mulai</label>
                                                            <p style="margin: 5px 0 0 0; color: #34495e; font-size: 16px;">${startDate}</p>
                                                        </div>
                                                    </div>
                                                    <div class="col-sm-6">
                                                        <div class="detail-item">
                                                            <label style="font-weight: 600; color: #2c3e50; font-size: 14px;">Tanggal Selesai</label>
                                                            <p style="margin: 5px 0 0 0; color: #34495e; font-size: 16px;">${endDate}</p>
                                                        </div>
                                                    </div>
                                                    <div class="col-12">
                                                        <div class="detail-item">
                                                            <label style="font-weight: 600; color: #2c3e50; font-size: 14px;">QR Code</label>
                                                            <div style="margin-top: 10px;">
                                                                <img src="generate_qr.php?nik=${student.nik}" 
                                                                     alt="QR Code ${student.nik}" 
                                                                     style="width: 120px; height: 120px; border-radius: 10px; border: 2px solid #e9ecef;"
                                                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                                                <div style="display: none; width: 120px; height: 120px; border-radius: 10px; border: 2px solid #e9ecef; background: #f8f9fa; display: flex; align-items: center; justify-content: center; color: #6c757d;">
                                                                    <small>QR Code<br>Tidak Tersedia</small>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer" style="border-top: 1px solid #e9ecef; padding: 20px 30px;">
                                        <a href="karyawan_edit_modern.php?id=${student.nik}" class="btn btn-primary" style="border-radius: 10px; padding: 10px 20px;">
                                            <i class="fas fa-edit me-2"></i>Edit Data
                                        </a>
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius: 10px; padding: 10px 20px;">
                                            <i class="fas fa-times me-2"></i>Tutup
                                        </button>
                                    </div>
                                </div>
                            </div>
                        `;
                        
                        // Show modal
                        const modal = new bootstrap.Modal(document.getElementById('studentDetailModal'));
                        modal.show();
                    } else {
                        alert('Gagal memuat data siswa: ' + (data.message || 'Unknown error'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan saat memuat data siswa');
                });
        }

        // Mata Pelajaran JavaScript Functions
        function editMapel(id, kode, nama) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_kode_mapel').value = kode;
            document.getElementById('edit_nama_mapel').value = nama;
            
            const editModal = new bootstrap.Modal(document.getElementById('editMapelModal'));
            editModal.show();
        }

        function deleteMapel(id, nama) {
            document.getElementById('delete_nama').textContent = nama;
            document.getElementById('delete_link').href = 'controller/mata_pelajaran_delete.php?id=' + id;
            
            const deleteModal = new bootstrap.Modal(document.getElementById('deleteMapelModal'));
            deleteModal.show();
        }

        // Tab active styles
        document.addEventListener('DOMContentLoaded', function() {
            const tabButtons = document.querySelectorAll('#mainTabs .nav-link');
            
            tabButtons.forEach(button => {
                button.addEventListener('click', function() {
                    // Remove active styles from all buttons
                    tabButtons.forEach(btn => {
                        btn.style.background = 'transparent';
                        btn.style.color = '#6c757d';
                    });
                    
                    // Add active styles to clicked button
                    this.style.background = 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)';
                    this.style.color = 'white';
                    this.style.boxShadow = '0 4px 15px rgba(102, 126, 234, 0.3)';
                });
            });

            // Set initial active tab style
            const activeTab = document.querySelector('#mainTabs .nav-link.active');
            if (activeTab) {
                activeTab.style.background = 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)';
                activeTab.style.color = 'white';
                activeTab.style.boxShadow = '0 4px 15px rgba(102, 126, 234, 0.3)';
            }
        });
    </script>

    <!-- Student Detail Modal -->
    <div class="modal fade" id="studentDetailModal" tabindex="-1" aria-hidden="true">
        <!-- Modal content will be populated by JavaScript -->
    </div>

    <!-- Edit Mata Pelajaran Modal -->
    <div class="modal fade" id="editMapelModal" tabindex="-1" aria-labelledby="editMapelModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content modal-modern">
                <div class="modal-header">
                    <h5 class="modal-title" id="editMapelModalLabel">
                        <i class="fas fa-edit me-2"></i>Edit Mata Pelajaran
                    </h5>
                    <button type="button" class="btn-close-modern" data-bs-dismiss="modal" aria-label="Close">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <form action="controller/mata_pelajaran_update.php" method="POST" id="editMapelForm">
                    <div class="modal-body">
                        <input type="hidden" id="edit_id" name="id">
                        <div class="mb-3">
                            <label for="edit_kode_mapel" class="form-label">
                                <i class="fas fa-code me-1"></i>Kode Mata Pelajaran
                            </label>
                            <input type="text" class="form-control" id="edit_kode_mapel" name="kode_mapel" maxlength="10" required style="border-radius: 10px; padding: 12px;">
                        </div>
                        <div class="mb-3">
                            <label for="edit_nama_mapel" class="form-label">
                                <i class="fas fa-book me-1"></i>Nama Mata Pelajaran
                            </label>
                            <input type="text" class="form-control" id="edit_nama_mapel" name="nama_mapel" maxlength="100" required style="border-radius: 10px; padding: 12px;">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-modern secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i>Batal
                        </button>
                        <button type="submit" class="btn-modern primary">
                            <i class="fas fa-save me-1"></i>Update
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Mata Pelajaran Modal -->
    <div class="modal fade" id="deleteMapelModal" tabindex="-1" aria-labelledby="deleteMapelModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content modal-modern">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteMapelModalLabel">
                        <i class="fas fa-trash me-2"></i>Konfirmasi Hapus
                    </h5>
                    <button type="button" class="btn-close-modern" data-bs-dismiss="modal" aria-label="Close">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Apakah Anda yakin ingin menghapus mata pelajaran <strong id="delete_nama"></strong>?</p>
                    <p class="text-danger">
                        <i class="fas fa-exclamation-triangle me-1"></i>
                        Tindakan ini tidak dapat dibatalkan.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-modern secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>Batal
                    </button>
                    <a href="#" id="delete_link" class="btn-modern danger">
                        <i class="fas fa-trash me-1"></i>Hapus
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>

</html>
