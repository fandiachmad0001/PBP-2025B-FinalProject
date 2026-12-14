<?php
session_start();

require_once __DIR__ . '/bin/database.php';
require_once __DIR__ . '/vendor/autoload.php';

$googleConfig = require __DIR__ . '/bin/google-config.php';

/**
 * Mengarahkan kembali ke halaman login dengan pesan error yang aman.
 */
function redirect_to_login(string $message): void
{
    $_SESSION['login_pesan'] = $message;
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

/**
 * Menghasilkan username unik (maksimal 50 karakter) dari nama/email Google.
 */
function generate_unique_username(mysqli $koneksi, string $preferredName, string $email): string
{
    $base = trim($preferredName);
    if ($base === '') {
        $base = strstr($email, '@', true) ?: 'user';
    }

    // Bersihkan karakter kontrol dan spasi berlebih
    $base = preg_replace('/\s+/', ' ', $base) ?? 'user';
    $base = trim($base);
    if ($base === '') {
        $base = 'user';
    }

    $maxLen = 50;
    $candidate = function_exists('mb_substr') ? mb_substr($base, 0, $maxLen, 'UTF-8') : substr($base, 0, $maxLen);

    $cek = mysqli_prepare($koneksi, "SELECT id_akun FROM akun WHERE username = ? LIMIT 1");
    if (!$cek) {
        return 'user_' . bin2hex(random_bytes(4));
    }

    $suffixNum = 0;
    while (true) {
        mysqli_stmt_bind_param($cek, 's', $candidate);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);

        if (mysqli_stmt_num_rows($cek) === 0) {
            mysqli_stmt_close($cek);
            return $candidate;
        }

        $suffixNum++;
        $suffix = '_' . $suffixNum;
        $prefixLen = $maxLen - strlen($suffix);
        $prefix = function_exists('mb_substr')
            ? mb_substr($base, 0, $prefixLen, 'UTF-8')
            : substr($base, 0, $prefixLen);
        $candidate = $prefix . $suffix;
    }
}

if (!empty($_GET['error'])) {
    redirect_to_login('Login Google dibatalkan atau ditolak.');
}

$code = (string) ($_GET['code'] ?? '');
$state = (string) ($_GET['state'] ?? '');
$expectedState = (string) ($_SESSION['google_oauth_state'] ?? '');
unset($_SESSION['google_oauth_state']);

if ($code === '' || $state === '' || $expectedState === '' || !hash_equals($expectedState, $state)) {
    redirect_to_login('Sesi login Google tidak valid. Silakan coba lagi.');
}

if (empty($googleConfig['client_id']) || empty($googleConfig['client_secret'])) {
    redirect_to_login('Konfigurasi Google OAuth belum lengkap.');
}

try {
    $client = create_google_oauth_client($googleConfig);
    $token = $client->fetchAccessTokenWithAuthCode($code);

    if (!is_array($token) || isset($token['error'])) {
        $errDesc = is_array($token) ? ($token['error_description'] ?? $token['error'] ?? 'Token error') : 'Invalid token';
        error_log('Google OAuth token error: ' . $errDesc);
        redirect_to_login('Gagal memverifikasi login Google. Silakan coba lagi.');
    }

    $client->setAccessToken($token);

    $oauth2 = new Google\Service\Oauth2($client);
    $googleUser = $oauth2->userinfo->get();

    $googleUid = trim((string) ($googleUser->id ?? ''));
    $email = strtolower(trim((string) ($googleUser->email ?? '')));
    $verifiedEmail = (bool) ($googleUser->verifiedEmail ?? false);
    $name = trim((string) ($googleUser->name ?? ''));

    if ($email === '' || $googleUid === '') {
        redirect_to_login('Data profil akun Google tidak lengkap.');
    }
} catch (Throwable $e) {
    error_log('Google OAuth exception: ' . $e->getMessage());
    redirect_to_login('Terjadi kesalahan saat login dengan Google.');
}

if (!$koneksi) {
    redirect_to_login('Koneksi database gagal.');
}

// Cari akun berdasarkan firebase_uid (Google sub/id) atau email
$stmtFind = mysqli_prepare(
    $koneksi,
    "SELECT id_akun, username, email, firebase_uid, role, auth_provider
     FROM akun
     WHERE firebase_uid = ? OR email = ?
     LIMIT 1"
);

if (!$stmtFind) {
    redirect_to_login('Terjadi kesalahan pada database.');
}

mysqli_stmt_bind_param($stmtFind, 'ss', $googleUid, $email);
mysqli_stmt_execute($stmtFind);
$result = mysqli_stmt_get_result($stmtFind);
$akun = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmtFind);

if ($akun) {
    $role = (string) ($akun['role'] ?? '');
    if (!in_array($role, ['admin', 'pelanggan'], true)) {
        redirect_to_login('Role akun tidak valid.');
    }

    // Jika akun ditemukan lewat email yang terverifikasi dan belum tertaut Google UID, tautkan
    if (empty($akun['firebase_uid'])) {
        if (!$verifiedEmail) {
            redirect_to_login('Email akun Google belum terverifikasi.');
        }

        $stmtLink = mysqli_prepare(
            $koneksi,
            "UPDATE akun SET firebase_uid = ?, email = COALESCE(NULLIF(email, ''), ?) WHERE id_akun = ?"
        );
        if ($stmtLink) {
            $idAkunTmp = (int) $akun['id_akun'];
            mysqli_stmt_bind_param($stmtLink, 'ssi', $googleUid, $email, $idAkunTmp);
            mysqli_stmt_execute($stmtLink);
            mysqli_stmt_close($stmtLink);
        }
    }

    $idAkun = (int) $akun['id_akun'];
    $username = (string) $akun['username'];
} else {
    if (!$verifiedEmail) {
        redirect_to_login('Email akun Google belum terverifikasi.');
    }

    $username = generate_unique_username($koneksi, $name, $email);
    $role = 'pelanggan';
    $authProvider = 'google';

    $stmtInsert = mysqli_prepare(
        $koneksi,
        "INSERT INTO akun (username, email, firebase_uid, password, role, auth_provider)
         VALUES (?, ?, ?, NULL, ?, ?)"
    );

    if (!$stmtInsert) {
        redirect_to_login('Gagal membuat akun baru.');
    }

    mysqli_stmt_bind_param($stmtInsert, 'sssss', $username, $email, $googleUid, $role, $authProvider);
    $ok = mysqli_stmt_execute($stmtInsert);
    $idAkun = (int) mysqli_insert_id($koneksi);
    mysqli_stmt_close($stmtInsert);

    if (!$ok || $idAkun <= 0) {
        redirect_to_login('Gagal menyimpan akun Google ke database.');
    }
}

session_regenerate_id(true);
$_SESSION['id_akun'] = $idAkun;
$_SESSION['username'] = $username;
$_SESSION['role'] = $role;
$_SESSION['email'] = $email;

if ($role === 'admin') {
    header('Location: ' . BASE_URL . '/admin/index.php');
} else {
    header('Location: ' . BASE_URL . '/pelanggan/index.php');
}
exit;
