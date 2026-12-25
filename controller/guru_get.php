<?php
include '../include/koneksi.php';
require_once '../include/auth.php';
require_admin('../', true);
require_once '../include/wali_sync.php';

header('Content-Type: application/json');

if (isset($_GET['id'])) {
    $id = mysqli_real_escape_string($GLOBALS["___mysqli_ston"], $_GET['id']);
    
    $query = "SELECT * FROM guru WHERE id = '$id'";
    $result = mysqli_query($GLOBALS["___mysqli_ston"], $query);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $teacher = mysqli_fetch_assoc($result);
        unset($teacher['password']);
        $wm = wali_map($GLOBALS["___mysqli_ston"]);
        $teacher['wali_kode'] = $wm[$teacher['nip']][0]['kode_kelas'] ?? '';
        
        echo json_encode([
            'success' => true,
            'data' => $teacher
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Data guru tidak ditemukan'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'ID guru tidak diberikan'
    ]);
}
?>
