<?php
session_start();

require_once __DIR__ . '/bin/database.php';
require_once __DIR__ . '/bin/auth.php';
require_guest();
require_once __DIR__ . '/vendor/autoload.php';

// Konfigurasi Google OAuth
$googleConfig = require __DIR__ . '/bin/google-config.php';

$client = create_google_oauth_client($googleConfig);

// State OAuth untuk keamanan
if (empty($_SESSION['google_oauth_state'])) {
    $_SESSION['google_oauth_state'] = bin2hex(random_bytes(32));
}

$client->setState($_SESSION['google_oauth_state']);

$googleLoginUrl = $client->createAuthUrl();

$pesan = '';

// Pesan dari callback atau registrasi
if (isset($_SESSION['login_pesan'])) {
    $pesan = $_SESSION['login_pesan'];
    unset($_SESSION['login_pesan']);
}

if (isset($_GET['register']) && $_GET['register'] === 'success') {
    $pesan = 'Registrasi berhasil! Silakan login.';
}

// Proses login username dan password
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {

        $pesan = 'Username dan password wajib diisi.';

    } else {

        $query = mysqli_prepare(
            $koneksi,
            "SELECT id_akun, username, email, password, role
             FROM akun
             WHERE username = ?
             LIMIT 1"
        );

        if (!$query) {

            $pesan = 'Terjadi kesalahan pada database.';

        } else {

            mysqli_stmt_bind_param($query, 's', $username);
            mysqli_stmt_execute($query);

            $hasil = mysqli_stmt_get_result($query);
            $akun = mysqli_fetch_assoc($hasil);

            $passwordValid = false;

            if ($akun && is_string($akun['password']) && $akun['password'] !== ''
                && password_verify($password, $akun['password'])) {
                $passwordValid = true;
            }

            if ($passwordValid) {

                if (!in_array($akun['role'], ['admin', 'pelanggan'], true)) {

                    $pesan = 'Role akun tidak valid.';

                } else {

                    session_regenerate_id(true);

                    $_SESSION['id_akun'] = $akun['id_akun'];
                    $_SESSION['username'] = $akun['username'];
                    $_SESSION['email'] = $akun['email'] ?? '';
                    $_SESSION['role'] = $akun['role'];

                    mysqli_stmt_close($query);

                    if ($akun['role'] === 'admin') {
                        header(
                            'Location: ' . BASE_URL . '/admin/index.php'
                        );
                    } else {
                        header(
                            'Location: ' . BASE_URL . '/pelanggan/index.php'
                        );
                    }

                    exit;
                }

            } else {

                $pesan = 'Username atau password salah.';

            }

            mysqli_stmt_close($query);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - AMP STORE</title>

    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/bin/logo/logo.png">

    <link
        rel="preconnect"
        href="https://cdn.jsdelivr.net"
        crossorigin
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="<?= BASE_URL ?>/css/user.css?v=20261213"
        rel="stylesheet"
    >

    <link href="<?= BASE_URL ?>/assets/tailwind.css?v=20261213" rel="stylesheet">

    <style>
        .login-divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 22px 0;
            color: #999;
            font-size: 12px;
        }

        .login-divider::before,
        .login-divider::after {
            content: "";
            flex: 1;
            height: 1px;
            background: #ddd;
        }

        .btn-google {
            width: 100%;
            min-height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;

            background: #fff;
            color: #333;

            border: 1px solid #ddd;
            border-radius: 10px;

            text-decoration: none;
            font-size: 14px;
            font-weight: 600;

            transition: 0.2s ease;
        }

        .btn-google img {
            width: 20px;
            height: 20px;
        }

        .btn-google:hover {
            background: #f7f7f7;
            border-color: #bbb;
            color: #222;
        }

        /* Teks kartu auth selalu terang (anti cache CSS lama) */
        .auth-card h2 {
            color: #ffffff;
            font-weight: 800;
            text-shadow: 0 0 12px rgba(0, 192, 255, 0.65), 0 1px 2px rgba(0, 0, 0, 0.6);
        }

        .auth-card .auth-subtitle {
            color: rgba(255, 255, 255, 0.75);
        }

        .auth-card .form-label {
            color: #ffffff;
            font-weight: 700;
            text-shadow: 0 0 8px rgba(0, 192, 255, 0.55), 0 1px 2px rgba(0, 0, 0, 0.6);
        }

        .auth-link {
            color: rgba(255, 255, 255, 0.7);
        }

        .auth-link a {
            color: #00c0ff;
        }

        .back-home {
            color: rgba(255, 255, 255, 0.65);
        }
    </style>

</head>

<body class="auth-page">

    <div class="auth-card">

        <img
            src="<?= BASE_URL ?>/bin/logo/logo.png"
            alt="AMP STORE"
            class="auth-logo"
        >

        <h2>Selamat Datang</h2>

        <p class="auth-subtitle">
            Login ke akun AMP STORE kamu
        </p>

        <?php if ($pesan !== ''): ?>

            <div class="alert alert-info py-2 rounded-3 text-center small">
                <?= htmlspecialchars(
                    $pesan,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </div>

        <?php endif; ?>

        <!-- LOGIN BIASA -->

        <form
            method="POST"
            action="<?= BASE_URL ?>/login.php"
        >

            <div class="mb-3">

                <label class="form-label">
                    Username
                </label>

                <input
                    type="text"
                    name="username"
                    class="form-control"
                    placeholder="Masukkan username"
                    autocomplete="username"
                    required
                >

            </div>

            <div class="mb-4">

                <label class="form-label">
                    Password
                </label>

                <input
                    type="password"
                    name="password"
                    class="form-control"
                    placeholder="Masukkan password"
                    autocomplete="current-password"
                    required
                >

            </div>

            <button
                type="submit"
                class="btn-auth"
            >
                Login
            </button>

        </form>

        <!-- PEMISAH -->

        <div class="login-divider">
            <span>ATAU</span>
        </div>

        <!-- LOGIN GOOGLE -->

        <a
            href="<?= htmlspecialchars(
                $googleLoginUrl,
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
            class="btn-google"
        >

            <img
                src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg"
                alt="Google"
            >

            <span>Login dengan Google</span>

        </a>

        <!-- LUPA PASSWORD -->

        <div class="auth-link">

            <a href="<?= BASE_URL ?>/reset.php">
                Lupa Password?
            </a>

        </div>

        <!-- REGISTER -->

        <div class="auth-link">

            Belum punya akun?

            <a href="<?= BASE_URL ?>/register.php">
                Register sekarang
            </a>

        </div>

        <!-- KEMBALI -->

        <a
            href="<?= BASE_URL ?>/index.php"
            class="back-home"
        >
            &larr; Kembali ke Beranda
        </a>

    </div>

</body>

</html>
