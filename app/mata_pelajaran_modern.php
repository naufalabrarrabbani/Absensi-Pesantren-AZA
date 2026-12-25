<?php
include '../include/koneksi.php';
session_start();
error_reporting(0);

// Check if user is logged in
if (!isset($_SESSION['level'])) {
    header('location:../login.php');
    exit();
}

$d_aplikasi = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * from aplikasi"));

// Get all subjects
$mapel_query = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM mata_pelajaran ORDER BY kode_mapel ASC, nama_mapel ASC");
$total_mapel = $mapel_query ? mysqli_num_rows($mapel_query) : 0;
$kode_result = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(DISTINCT kode_mapel) AS c FROM mata_pelajaran");
$total_kode = $kode_result ? mysqli_fetch_array($kode_result)['c'] : 0;
$guru_result = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(DISTINCT mata_pelajaran) AS c FROM guru WHERE mata_pelajaran IS NOT NULL AND mata_pelajaran <> ''");
$total_dipakai = $guru_result ? mysqli_fetch_array($guru_result)['c'] : 0;
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $d_aplikasi['nama_aplikasi']; ?> - Master Data Mata Pelajaran</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">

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
    
        .badge-kode {
            background-color: #eceafc;
            color: #4640DE;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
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
        <a href="mata_pelajaran_modern.php" class="sidebar-item active">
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
    <div class="main-content">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="mb-0">
                <i class="fas fa-book me-3"></i>Master Data Mata Pelajaran
            </h1>
            <p class="mb-0 mt-2">Kelola daftar mata pelajaran yang digunakan pada data guru</p>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars(base64_decode($_GET['success'])); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars(base64_decode($_GET['error'])); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stats-number"><?= $total_mapel; ?></div>
                            <div class="stats-label">Total Mata Pelajaran</div>
                        </div>
                        <div class="text-primary"><i class="fas fa-book fa-2x"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stats-number"><?= $total_kode; ?></div>
                            <div class="stats-label">Kode Unik</div>
                        </div>
                        <div class="text-success"><i class="fas fa-code fa-2x"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stats-number"><?= $total_dipakai; ?></div>
                            <div class="stats-label">Dipakai pada Data Guru</div>
                        </div>
                        <div class="text-warning"><i class="fas fa-chalkboard-teacher fa-2x"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Data Card -->
        <div class="data-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3 class="mb-0">
                    <i class="fas fa-list me-2"></i>Daftar Mata Pelajaran
                </h3>
                <button class="btn btn-modern primary" data-bs-toggle="modal" data-bs-target="#addModal">
                    <i class="fas fa-plus me-2"></i>Tambah Mata Pelajaran
                </button>
            </div>

            <div class="table-responsive">
                <table class="table table-modern" id="mapelTable">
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
                        if ($mapel_query && mysqli_num_rows($mapel_query) > 0) {
                            while ($row = mysqli_fetch_array($mapel_query)) {
                                $kode = htmlspecialchars($row['kode_mapel'], ENT_QUOTES);
                                $nama = htmlspecialchars($row['nama_mapel'], ENT_QUOTES);
                                echo "<tr>";
                                echo "<td>" . $no++ . "</td>";
                                echo "<td><span class='badge-kode'>" . $kode . "</span></td>";
                                echo "<td>" . $nama . "</td>";
                                echo "<td><div class='action-buttons'>";
                                echo "<button class='btn btn-warning btn-edit' data-id='" . (int)$row['id'] . "' data-kode='" . $kode . "' data-nama='" . $nama . "' title='Edit'><i class='fas fa-edit'></i></button>";
                                echo "<button class='btn btn-danger btn-delete' data-id='" . (int)$row['id'] . "' data-nama='" . $nama . "' title='Hapus'><i class='fas fa-trash'></i></button>";
                                echo "</div></td>";
                                echo "</tr>";
                            }
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add Modal -->
    <div class="modal fade" id="addModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Tambah Mata Pelajaran</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="controller/mata_pelajaran_simpan.php" method="POST" id="addMapelForm">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="kode_mapel" class="form-label">Kode Mata Pelajaran</label>
                            <input type="text" class="form-control" id="kode_mapel" name="kode_mapel"
                                   placeholder="Contoh: MTK, IPA, IPS" maxlength="10" required>
                        </div>
                        <div class="mb-3">
                            <label for="nama_mapel" class="form-label">Nama Mata Pelajaran</label>
                            <input type="text" class="form-control" id="nama_mapel" name="nama_mapel"
                                   placeholder="Contoh: Matematika" maxlength="100" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-modern primary"><i class="fas fa-save me-1"></i>Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Mata Pelajaran</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="controller/mata_pelajaran_update.php" method="POST" id="editMapelForm">
                    <div class="modal-body">
                        <input type="hidden" id="edit_id" name="id">
                        <div class="mb-3">
                            <label for="edit_kode_mapel" class="form-label">Kode Mata Pelajaran</label>
                            <input type="text" class="form-control" id="edit_kode_mapel" name="kode_mapel" maxlength="10" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_nama_mapel" class="form-label">Nama Mata Pelajaran</label>
                            <input type="text" class="form-control" id="edit_nama_mapel" name="nama_mapel" maxlength="100" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-modern primary"><i class="fas fa-save me-1"></i>Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-trash me-2"></i>Konfirmasi Hapus</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Apakah Anda yakin ingin menghapus mata pelajaran <strong id="delete_nama"></strong>?</p>
                    <p class="text-danger mb-0"><i class="fas fa-exclamation-triangle me-1"></i>Tindakan ini tidak dapat dibatalkan.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <a href="#" id="delete_link" class="btn btn-modern danger"><i class="fas fa-trash me-1"></i>Hapus</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>

    <script>
        $(document).ready(function() {
            $('#mapelTable').DataTable({
                language: { url: "//cdn.datatables.net/plug-ins/1.13.7/i18n/id.json" },
                pageLength: 10,
                ordering: true,
                searching: true
            });
        });

        $(document).on('click', '.btn-edit', function() {
            $('#edit_id').val($(this).data('id'));
            $('#edit_kode_mapel').val($(this).data('kode'));
            $('#edit_nama_mapel').val($(this).data('nama'));
            new bootstrap.Modal(document.getElementById('editModal')).show();
        });

        $(document).on('click', '.btn-delete', function() {
            $('#delete_nama').text($(this).data('nama'));
            $('#delete_link').attr('href', 'controller/mata_pelajaran_delete.php?id=' + $(this).data('id'));
            new bootstrap.Modal(document.getElementById('deleteModal')).show();
        });

        $('#addMapelForm, #editMapelForm').on('submit', function(e) {
            let ok = true;
            $(this).find('input[type=text]').each(function() {
                if ($(this).val().trim() === '') ok = false;
            });
            if (!ok) {
                e.preventDefault();
                alert('Semua field wajib diisi!');
            }
        });
    </script>
</body>
</html>
