<?php
/**
 * Migrasi skema idempoten untuk RBAC guru & modul pembayaran.
 * Aman dipanggil berkali-kali; dijalankan otomatis dari halaman login,
 * kelas, guru, dan pembayaran sehingga DB Hostinger ikut ter-update
 * tanpa perlu menjalankan SQL manual.
 */

function schema_col($c, $table, $col)
{
    $r = mysqli_query($c, "SHOW COLUMNS FROM `$table` LIKE '" . mysqli_real_escape_string($c, $col) . "'");
    return $r ? mysqli_fetch_assoc($r) : null;
}

function ensure_schema($c = null)
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $c = $c ?: $GLOBALS['___mysqli_ston'];

    // 1. Kolom password cukup panjang untuk hash bcrypt/argon.
    foreach (['user', 'guru'] as $t) {
        $col = schema_col($c, $t, 'password');
        if ($col && preg_match('/\((\d+)\)/', $col['Type'], $m) && (int) $m[1] < 255) {
            mysqli_query($c, "ALTER TABLE `$t` MODIFY `password` VARCHAR(255) NULL");
        }
    }

    // 2. Relasi wali kelas -> guru (NIP).
    if (!schema_col($c, 'kelas', 'wali_nip')) {
        mysqli_query($c, "ALTER TABLE kelas ADD COLUMN wali_nip VARCHAR(30) NULL AFTER wali_kelas, ADD INDEX idx_wali_nip (wali_nip)");
        // Tautkan otomatis bila nama wali_kelas persis sama dengan nama guru.
        // Gelar setelah koma diabaikan ("Budi Santoso, S.Pd" = "Budi Santoso").
        mysqli_query($c, "UPDATE kelas k JOIN guru g
                            ON LOWER(TRIM(SUBSTRING_INDEX(g.nama, ',', 1))) = LOWER(TRIM(SUBSTRING_INDEX(k.wali_kelas, ',', 1)))
                          SET k.wali_nip = g.nip WHERE k.wali_nip IS NULL AND k.wali_kelas <> ''");
    }

    // 3. Master jenis pembayaran.
    $r = mysqli_query($c, "SHOW TABLES LIKE 'jenis_pembayaran'");
    if (!$r || mysqli_num_rows($r) == 0) {
        mysqli_query($c, "CREATE TABLE jenis_pembayaran (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama VARCHAR(100) NOT NULL,
            nominal INT NOT NULL DEFAULT 0,
            bulanan TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = ditagih tiap bulan',
            aktif TINYINT(1) NOT NULL DEFAULT 1,
            urutan INT NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $seed = [
            ['SPP', 60000, 1], ['Pondok', 600000, 1], ['UAS', 100000, 0], ['UTS', 80000, 0],
            ['Modul', 150000, 0], ['Studi Tour', 300000, 0], ['SPMB Tahap 1', 1300000, 0],
            ['SPMB Tahap 2', 1600000, 0], ['SPMB Tahap 3', 2100000, 0],
        ];
        $st = mysqli_prepare($c, "INSERT INTO jenis_pembayaran (nama, nominal, bulanan, urutan) VALUES (?,?,?,?)");
        foreach ($seed as $i => $s) {
            $u = $i + 1;
            mysqli_stmt_bind_param($st, 'siii', $s[0], $s[1], $s[2], $u);
            mysqli_stmt_execute($st);
        }
    }

    // 4. Transaksi pembayaran.
    $r = mysqli_query($c, "SHOW TABLES LIKE 'pembayaran'");
    if (!$r || mysqli_num_rows($r) == 0) {
        mysqli_query($c, "CREATE TABLE pembayaran (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nik VARCHAR(30) NOT NULL,
            kode_kelas VARCHAR(30) NULL,
            jenis_id INT NOT NULL,
            bulan TINYINT NOT NULL,
            tahun SMALLINT NOT NULL,
            metode VARCHAR(40) NOT NULL,
            nominal INT NOT NULL,
            keterangan VARCHAR(255) NULL,
            input_role VARCHAR(10) NOT NULL,
            input_by VARCHAR(30) NOT NULL,
            input_nama VARCHAR(100) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_periode (jenis_id, tahun, bulan),
            INDEX idx_nik (nik),
            INDEX idx_kelas (kode_kelas)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    // 5. Status pembayaran yang dipilih saat input (DP / Cicil / Lunas).
    //    Baris lama tetap NULL (status dihitung dari nominal).
    if (!schema_col($c, 'pembayaran', 'status_bayar')) {
        try {
            mysqli_query($c, "ALTER TABLE pembayaran ADD COLUMN status_bayar ENUM('DP','CICIL','LUNAS') NULL AFTER nominal");
        } catch (mysqli_sql_exception $ex) {
            // Request lain menambahkan kolom di saat bersamaan (Duplicate column) — abaikan.
        }
    }
}
