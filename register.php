<?php
session_start();
require_once __DIR__ . '/bin/database.php';
require_once __DIR__ . '/bin/auth.php';
require_guest();
require_once __DIR__ . '/vendor/autoload.php';

// Konfigurasi Google OAuth
$googleConfig = require __DIR__ . '/bin/google-config.php';
$client = create_google_oauth_client($googleConfig);

if (empty($_SESSION['google_oauth_state'])) {
    $_SESSION['google_oauth_state'] = bin2hex(random_bytes(32));
}

$client->setState($_SESSION['google_oauth_state']);
$googleLoginUrl = $client->createAuthUrl();

$pesan = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = trim($_POST['username'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    // Validasi input
    if ($username == "" || $password == "" || $konfirmasi == "") {

        $pesan = "Semua kolom wajib diisi.";

    } elseif ($email === '') {

        $pesan = "Email wajib diisi.";

    } elseif (strlen($username) > 100) {

        $pesan = "Username maksimal 100 karakter.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $pesan = "Format email tidak valid.";

    } elseif (strlen($password) < 8) {

        $pesan = "Password minimal 8 karakter.";

    } elseif ($password !== $konfirmasi) {

        $pesan = "Konfirmasi password tidak sesuai.";

    } else {

        // Cek username di database
        $cek = mysqli_prepare(
            $koneksi,
            "SELECT id_akun FROM akun WHERE username = ?"
        );

        mysqli_stmt_bind_param($cek, "s", $username);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);

        // Cek email di database
        $cek_email = mysqli_prepare(
            $koneksi,
            "SELECT id_akun FROM akun WHERE email = ?"
        );
        mysqli_stmt_bind_param($cek_email, "s", $email);
        mysqli_stmt_execute($cek_email);
        mysqli_stmt_store_result($cek_email);
        $email_sudah_dipakai = mysqli_stmt_num_rows($cek_email) > 0;

        if (mysqli_stmt_num_rows($cek) > 0) {

            $pesan = "Username sudah digunakan.";

        } elseif ($email_sudah_dipakai) {

            $pesan = "Email sudah digunakan.";

        } else {

            // Password disimpan sebagai hash, bukan teks biasa
            $password_db = password_hash($password, PASSWORD_DEFAULT);

            // Role otomatis pelanggan
            $role = "pelanggan";

            // Insert data akun
            $query = mysqli_prepare(
                $koneksi,
                "INSERT INTO akun (username, email, password, role)
                 VALUES (?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $query,
                "ssss",
                $username,
                $email,
                $password_db,
                $role
            );

            if (mysqli_stmt_execute($query)) {

                mysqli_stmt_close($query);
                mysqli_stmt_close($cek);
                mysqli_stmt_close($cek_email);

                header("Location: " . BASE_URL . "/login.php?register=success");
                exit;

            } else {

                $pesan = "Registrasi gagal. Silakan coba kembali.";

            }

            mysqli_stmt_close($query);
        }

        mysqli_stmt_close($cek);
        mysqli_stmt_close($cek_email);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - AMP STORE</title>
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/bin/logo/logo.png">
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/css/user.css?v=20261213" rel="stylesheet">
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
    <img src="<?= BASE_URL ?>/bin/logo/logo.png" alt="AMP STORE" class="auth-logo">
    <h2>Buat Akun</h2>
    <p class="auth-subtitle">Daftar dan mulai jelajahi AMP STORE</p>

    <?php if ($pesan != ""): ?>
        <div class="alert alert-danger py-2 rounded-3 text-center small">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= BASE_URL ?>/register.php">
        <div class="mb-3">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-control" placeholder="Masukkan username" maxlength="100" autocomplete="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" placeholder="Masukkan email" autocomplete="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" placeholder="Minimal 8 karakter" minlength="8" autocomplete="new-password" required>
        </div>

        <div class="mb-4">
            <label class="form-label">Konfirmasi Password</label>
            <input type="password" name="konfirmasi" class="form-control" placeholder="Ulangi password" minlength="8" autocomplete="new-password" required>
        </div>

        <button type="submit" class="btn-auth">Register</button>
    </form>

    <div class="login-divider">
        <span>ATAU</span>
    </div>

    <a href="<?= htmlspecialchars($googleLoginUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn-google">
        <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" alt="Google">
        <span>Login dengan Google</span>
    </a>

    <div class="auth-link">
        Sudah punya akun?
        <a href="<?= BASE_URL ?>/login.php">Login di sini</a>
    </div>

    <a href="<?= BASE_URL ?>/index.php" class="back-home">&larr; Kembali ke Beranda</a>
</div>

</body>
</html>
