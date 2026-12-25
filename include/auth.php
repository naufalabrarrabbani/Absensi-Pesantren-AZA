<?php
/**
 * Helper autentikasi & RBAC.
 *
 * Peran:
 *  - admin : login lewat tabel `user` (superadmin/adminarea/supervisor).
 *            Session: username, nama, level, area, role='admin'.
 *  - guru  : login lewat tabel `guru` (NIP + password).
 *            Session: guru_nip, guru_nama, role='guru'.
 *            Guru TIDAK punya $_SESSION['username'] / ['level'], sehingga
 *            semua halaman admin lama (yang mengecek key itu) tetap tertutup.
 */

if (session_status() === PHP_SESSION_NONE) {
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function auth_is_admin()
{
    return isset($_SESSION['username'], $_SESSION['level']);
}

function auth_is_guru()
{
    return isset($_SESSION['guru_nip']) && ($_SESSION['role'] ?? '') === 'guru';
}

/** Halaman khusus admin. $base = path relatif ke root aplikasi. */
function require_admin($base = '../', $json = false)
{
    if (auth_is_admin()) {
        return;
    }
    if ($json) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Sesi admin tidak valid']);
        exit();
    }
    header('Location: ' . $base . 'login.php');
    exit();
}

/** Halaman khusus guru. */
function require_guru($base = '../')
{
    if (auth_is_guru()) {
        return;
    }
    header('Location: ' . $base . 'login_guru.php');
    exit();
}

/** Mulai sesi baru setelah login berhasil (cegah session fixation). */
function auth_fresh_session()
{
    session_regenerate_id(true);
    $_SESSION = [];
}

/** Cek password; mendukung hash baru maupun plaintext lama. */
function auth_check_password($input, $stored)
{
    if ($stored === null || $stored === '') {
        return false;
    }
    $info = password_get_info($stored);
    if (!empty($info['algo'])) {
        return password_verify($input, $stored);
    }
    // Data lama masih plaintext.
    return hash_equals((string) $stored, (string) $input);
}

function auth_needs_upgrade($stored)
{
    $info = password_get_info((string) $stored);
    return empty($info['algo']) || password_needs_rehash($stored, PASSWORD_DEFAULT);
}

/** Batasi percobaan login per sesi + per username (sederhana, tanpa tabel). */
function auth_throttled($key)
{
    $t = $_SESSION['login_fail'][$key] ?? null;
    return $t && $t['n'] >= 5 && (time() - $t['at']) < 300;
}

function auth_fail($key)
{
    $t = $_SESSION['login_fail'][$key] ?? ['n' => 0, 'at' => time()];
    if (time() - $t['at'] >= 300) {
        $t = ['n' => 0, 'at' => time()];
    }
    $t['n']++;
    $t['at'] = time();
    $_SESSION['login_fail'][$key] = $t;
    usleep(400000);
}

function auth_clear_fail($key)
{
    unset($_SESSION['login_fail'][$key]);
}

/* ---------- CSRF ---------- */

function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_valid()
{
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

function e($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}
