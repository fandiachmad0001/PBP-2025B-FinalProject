<?php
session_start();
require_once dirname(__DIR__) . "/bin/database.php";
require_once dirname(__DIR__) . "/bin/auth.php";
require_login();
$home_url = get_home_url();

if (isset($_POST["logout"])) {
    session_unset();
    session_destroy();
    header("Location: " . BASE_URL . "/index.php");
    exit;
}

if (isset($_POST['home'])) {
    header("Location: " . $home_url);
    exit;
}

$id_akun  = (int) ($_SESSION['id_akun'] ?? 0);
$username = $_SESSION['username'] ?? '';

// Ambil data user saat ini dari database
$user_data = null;
if ($id_akun > 0) {
    $stmt_user = mysqli_prepare($koneksi, "SELECT id_akun, username, email, password FROM akun WHERE id_akun = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt_user, "i", $id_akun);
} else {
    $stmt_user = mysqli_prepare($koneksi, "SELECT id_akun, username, email, password FROM akun WHERE username = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt_user, "s", $username);
}

if ($stmt_user) {
    mysqli_stmt_execute($stmt_user);
    $res_user  = mysqli_stmt_get_result($stmt_user);
    $user_data = mysqli_fetch_assoc($res_user);
    mysqli_stmt_close($stmt_user);
}

if (!$user_data) {
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

$id_akun          = (int) $user_data['id_akun'];
$current_username = $user_data['username'];
$current_email    = $user_data['email'] ?? '';
$current_password = $user_data['password'];

$pesan_sukses = "";
$pesan_error  = "";
$tampilkanKolomPassword = false;

if (isset($_POST['update_user'])) {
    $username_baru       = trim($_POST['username'] ?? '');
    $email_baru          = strtolower(trim($_POST['email'] ?? ''));

    if ($username_baru === '') {
        $pesan_error = "Username / nama tidak boleh kosong.";
    } elseif (strlen($username_baru) > 50) {
        $pesan_error = "Username maksimal 50 karakter.";
    } elseif ($email_baru === '') {
        $pesan_error = "Email wajib diisi.";
    } elseif (!filter_var($email_baru, FILTER_VALIDATE_EMAIL)) {
        $pesan_error = "Format email tidak valid.";
    } else {
        // Pengecekan agar tidak terjadi username yang sama dengan akun lain
        $cek = mysqli_prepare($koneksi, "SELECT id_akun FROM akun WHERE username = ? AND id_akun != ? LIMIT 1");
        mysqli_stmt_bind_param($cek, "si", $username_baru, $id_akun);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);

        // Pengecekan agar tidak terjadi email yang sama dengan akun lain
        $cek_email = mysqli_prepare($koneksi, "SELECT id_akun FROM akun WHERE email = ? AND id_akun != ? LIMIT 1");
        mysqli_stmt_bind_param($cek_email, "si", $email_baru, $id_akun);
        mysqli_stmt_execute($cek_email);
        mysqli_stmt_store_result($cek_email);

        if (mysqli_stmt_num_rows($cek) > 0) {
            $pesan_error = "Username sudah digunakan. Silakan pilih username lain.";
            mysqli_stmt_close($cek);
            mysqli_stmt_close($cek_email);
        } elseif (mysqli_stmt_num_rows($cek_email) > 0) {
            $pesan_error = "Email sudah digunakan. Silakan pilih email lain.";
            mysqli_stmt_close($cek);
            mysqli_stmt_close($cek_email);
        } else {
            mysqli_stmt_close($cek);
            mysqli_stmt_close($cek_email);

            $stmt_update = mysqli_prepare($koneksi, "UPDATE akun SET username = ?, email = ? WHERE id_akun = ?");
            mysqli_stmt_bind_param($stmt_update, "ssi", $username_baru, $email_baru, $id_akun);

            if ($stmt_update && mysqli_stmt_execute($stmt_update)) {
                $_SESSION['id_akun']  = $id_akun;
                $_SESSION['username'] = $username_baru;
                $_SESSION['email']    = $email_baru;
                $current_username     = $username_baru;
                $current_email        = $email_baru;
                $pesan_sukses         = "Informasi akun berhasil diperbarui.";
            } else {
                $pesan_error = "Gagal memperbarui informasi akun. Silakan coba lagi.";
            }

            if ($stmt_update) {
                mysqli_stmt_close($stmt_update);
            }
        }
    }
}

if (isset($_POST['ganti_password'])) {
    $tampilkanKolomPassword = true;

    $password_lama       = $_POST['password_lama'] ?? '';
    $password_baru       = $_POST['password_baru'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

    $punyaPasswordLokal = $current_password !== null && $current_password !== '';
    $passwordLamaValid = $punyaPasswordLokal
        && password_verify($password_lama, (string) $current_password);

    if ($punyaPasswordLokal && $password_lama === '') {
        $pesan_error = "Password lama wajib diisi untuk mengganti password.";
    } elseif ($punyaPasswordLokal && !$passwordLamaValid) {
        $pesan_error = "Password lama tidak benar.";
    } elseif (strlen($password_baru) < 8) {
        $pesan_error = "Password baru minimal 8 karakter.";
    } elseif ($password_baru !== '' && $password_baru === $password_lama) {
        $pesan_error = "password tidak boleh sama dengan yang sekarang!";
    } elseif ($password_baru !== $konfirmasi_password) {
        $pesan_error = "Konfirmasi password tidak sama.";
    } else {
        $stmt_password = mysqli_prepare($koneksi, "UPDATE akun SET password = ? WHERE id_akun = ?");
        mysqli_stmt_bind_param($stmt_password, "si", password_hash($password_baru, PASSWORD_DEFAULT), $id_akun);

        if ($stmt_password && mysqli_stmt_execute($stmt_password)) {
            $pesan_sukses = "Password berhasil diubah.";
            $tampilkanKolomPassword = false;
        } else {
            $pesan_error = "Gagal mengubah password. Silakan coba lagi.";
        }

        if ($stmt_password) {
            mysqli_stmt_close($stmt_password);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/bin/logo/logo.png">
    <title>AMP STORE - Pengaturan Akun</title>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/css/user.css?v=20261213" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/tailwind.css?v=20261213" rel="stylesheet">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark navbar-amp sticky-top" id="navbar">
    <div class="container-fluid px-4">
        <a href="<?= htmlspecialchars($home_url, ENT_QUOTES, 'UTF-8'); ?>" class="navbar-brand logo-link">
            <img src="<?= BASE_URL ?>/bin/logo/logo.png" alt="AMP STORE" class="logo-amp">
        </a>
        <h1 id="namanav">AMP STORE</h1>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMenu" aria-controls="navbarMenu" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMenu">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
                <li class="nav-item">
                    <span class="nav-username"><?= htmlspecialchars($current_username, ENT_QUOTES, 'UTF-8'); ?></span>
                </li>
                <li class="nav-item">
                    <form action="" method="POST" class="d-inline">
                        <button type="submit" name="home" class="nav-link">Home</button>
                    </form>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>/pelanggan/history.php" class="nav-link">History</a>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>/pelanggan/updateuser.php" class="nav-link active">Informasi Pribadi</a>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>/pelanggan/jualakun.php" class="nav-link">Jual Akun</a>
                </li>
                <li class="nav-item">
                    <form action="" method="POST" class="d-inline">
                        <button type="submit" name="logout" id="logout" class="btn btn-logout">Logout</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- FORM UPDATE USER -->
<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <div class="mb-3">
                <a href="<?= htmlspecialchars($home_url, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-outline-secondary btn-sm">&larr; Kembali ke Beranda</a>
            </div>

            <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
                <div class="card-header bg-dark text-white fw-bold py-3">
                    Pengaturan Informasi Akun
                </div>
                <div class="card-body p-4">
                    <?php if ($pesan_sukses !== ''): ?>
                        <div class="alert alert-success rounded-3">
                            <?= htmlspecialchars($pesan_sukses, ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($pesan_error !== ''): ?>
                        <div class="alert alert-danger rounded-3">
                            <?= htmlspecialchars($pesan_error, ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>

                    <form action="" method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama / Username</label>
                            <input
                                type="text"
                                name="username"
                                class="form-control"
                                maxlength="50"
                                value="<?= htmlspecialchars($_POST['username'] ?? $current_username, ENT_QUOTES, 'UTF-8'); ?>"
                                required
                            >
                            <div class="form-text">Username harus unik dan maksimal 50 karakter.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email</label>
                            <input
                                type="email"
                                name="email"
                                class="form-control"
                                placeholder="Masukkan email"
                                autocomplete="email"
                                value="<?= htmlspecialchars($_POST['email'] ?? $current_email, ENT_QUOTES, 'UTF-8'); ?>"
                                required
                            >
                            <div class="form-text">Email dipakai untuk reset sandi dan pengiriman detail pembelian.</div>
                        </div>

                        <button type="submit" name="update_user" class="btn btn-amp-gold w-100 py-2 mb-2">
                            Simpan Perubahan
                        </button>
                    </form>

                    <button
                        type="button"
                        class="btn btn-outline-secondary w-100 py-2"
                        data-bs-toggle="collapse"
                        data-bs-target="#kolomPassword"
                        aria-expanded="<?= $tampilkanKolomPassword ? 'true' : 'false'; ?>"
                        aria-controls="kolomPassword"
                    >
                        Change Password
                    </button>

                    <div class="collapse mt-3<?= $tampilkanKolomPassword ? ' show' : ''; ?>" id="kolomPassword">
                        <form action="" method="POST">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Password Lama</label>
                                <input
                                    type="password"
                                    name="password_lama"
                                    class="form-control"
                                    placeholder="Masukkan password lama"
                                    autocomplete="current-password"
                                >
                                <div class="form-text">Wajib diisi bila ingin mengubah password.</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Password Baru</label>
                                <input
                                    type="password"
                                    name="password_baru"
                                    class="form-control"
                                    placeholder="Minimal 8 karakter"
                                    minlength="8"
                                    autocomplete="new-password"
                                >
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-semibold">Konfirmasi Password Baru</label>
                                <input
                                    type="password"
                                    name="konfirmasi_password"
                                    class="form-control"
                                    placeholder="Ulangi password baru"
                                    minlength="8"
                                    autocomplete="new-password"
                                >
                            </div>

                            <button type="submit" name="ganti_password" class="btn btn-amp-gold w-100 py-2">
                                Simpan Password Baru
                            </button>
                        </form>

                        <div class="text-center mt-3">
                            <a href="<?= BASE_URL ?>/reset.php" class="small text-decoration-none">Lupa Password</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- FOOTER -->
<footer class="footer-amp">
    <div class="container text-center">
        <h5>AMP STORE</h5>
        <p>Marketplace jual beli akun game.</p>
        <p class="copyright">&copy; 2026 AMP STORE. All Rights Reserved.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" defer></script>
</body>
</html>
