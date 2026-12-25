<?php
/**
 * Sinkronisasi data Guru <-> Wali Kelas (tabel kelas, kolom wali_nip + wali_kelas).
 * wali_nip adalah sumber kebenaran; wali_kelas (teks nama) disalin dari guru.nama
 * agar laporan lama yang membaca wali_kelas tetap menampilkan nama terbaru.
 */

require_once __DIR__ . '/schema.php';

function wali_exec($c, $sql, $types, ...$params)
{
    $st = mysqli_prepare($c, $sql);
    mysqli_stmt_bind_param($st, $types, ...$params);
    return mysqli_stmt_execute($st);
}

/** Tetapkan guru $nip sebagai wali kelas $kode ('' = bukan wali kelas mana pun). */
function wali_set($c, $nip, $kode)
{
    ensure_schema($c);
    // Lepas dari kelas lama yang tidak dipilih lagi.
    wali_exec($c, "UPDATE kelas SET wali_nip = NULL, wali_kelas = '' WHERE wali_nip = ? AND kode_kelas <> ?", 'ss', $nip, $kode);
    if ($kode === '') {
        return;
    }
    wali_exec($c, "UPDATE kelas k JOIN guru g ON g.nip = ? SET k.wali_nip = g.nip, k.wali_kelas = g.nama WHERE k.kode_kelas = ?", 'ss', $nip, $kode);
}

/** Setelah data guru diubah (nama / NIP), ikutkan ke kelas yang diwalikan. */
function wali_sync_guru($c, $old_nip, $new_nip, $nama)
{
    ensure_schema($c);
    wali_exec($c, "UPDATE kelas SET wali_nip = ?, wali_kelas = ? WHERE wali_nip = ?", 'sss', $new_nip, $nama, $old_nip);
}

/** Guru dihapus: kosongkan wali kelasnya. */
function wali_on_delete($c, $nip)
{
    ensure_schema($c);
    wali_exec($c, "UPDATE kelas SET wali_nip = NULL, wali_kelas = '' WHERE wali_nip = ?", 's', $nip);
}

/** Peta NIP => daftar kelas yang diwalikan. */
function wali_map($c)
{
    ensure_schema($c);
    $map = [];
    $r = mysqli_query($c, "SELECT kode_kelas, nama_kelas, wali_nip FROM kelas WHERE wali_nip IS NOT NULL AND wali_nip <> '' ORDER BY tingkat, kode_kelas");
    while ($r && $k = mysqli_fetch_assoc($r)) {
        $map[$k['wali_nip']][] = $k;
    }
    return $map;
}

/** Semua kelas (untuk dropdown) beserta nama wali saat ini. */
function wali_kelas_options($c)
{
    ensure_schema($c);
    $r = mysqli_query($c, "SELECT k.kode_kelas, k.nama_kelas, k.wali_nip, COALESCE(g.nama, k.wali_kelas) AS wali
                           FROM kelas k LEFT JOIN guru g ON g.nip = k.wali_nip
                           ORDER BY k.tingkat, k.kode_kelas");
    return $r ? mysqli_fetch_all($r, MYSQLI_ASSOC) : [];
}

/** Perbaiki data yang terlanjur tidak cocok: nama wali ikut guru.nama, NIP yatim dikosongkan. */
function wali_heal($c)
{
    ensure_schema($c);
    mysqli_query($c, "UPDATE kelas k JOIN guru g ON g.nip = k.wali_nip SET k.wali_kelas = g.nama WHERE NOT (k.wali_kelas <=> g.nama)");
    mysqli_query($c, "UPDATE kelas k LEFT JOIN guru g ON g.nip = k.wali_nip SET k.wali_nip = NULL
                      WHERE k.wali_nip IS NOT NULL AND g.nip IS NULL");
}
