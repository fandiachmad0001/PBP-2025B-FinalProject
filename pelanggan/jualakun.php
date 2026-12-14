<?php
    session_start();
    include dirname(__DIR__) . "/bin/database.php";
    require_once dirname(__DIR__) . "/bin/auth.php";
    require_login();
    $username = $_SESSION['username'] ?? '';
    $home_url = get_home_url();

    if (isset($_POST["logout"])) {
        session_unset();
        session_destroy();
        header('location: ' . BASE_URL . '/index.php');
        exit;
    }

    if (isset($_POST['home'])) {
        header('location: ' . $home_url);
        exit;
    }

    $pesan_wa = urlencode("Halo Admin AMP STORE, saya ingin menjual akun game.");
    $link_wa = "https://wa.me/6282282531465?text=" . $pesan_wa;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/bin/logo/logo.png">
    <title>Jual Akun - AMP STORE</title>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/css/user.css?v=20261213" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/tailwind.css?v=20261213" rel="stylesheet">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark navbar-amp sticky-top" id="navbar">
    <div class="container-fluid px-4">

        <!-- LOGO DI KIRI -->
        <a href="<?= htmlspecialchars($home_url, ENT_QUOTES, 'UTF-8'); ?>" class="navbar-brand logo-link">
            <img src="<?= BASE_URL ?>/bin/logo/logo.png" alt="AMP STORE" class="logo-amp">
        </a>
        <h1 id="namanav">AMP STORE</h1>

        <!-- Tombol toggler (kanan) -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMenu" aria-controls="navbarMenu" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Panel menu -->
        <div class="collapse navbar-collapse" id="navbarMenu">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
                <?php if ($username !== ''): ?>
                <li class="nav-item">
                    <span class="nav-username"><?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></span>
                </li>
                <?php endif; ?>
                <li class="nav-item">
                    <form action="" method="POST" class="d-inline">
                        <button type="submit" name="home" class="nav-link">Home</button>
                    </form>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>/pelanggan/history.php" class="nav-link">History</a>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>/pelanggan/updateuser.php" class="nav-link">Informasi Pribadi</a>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>/pelanggan/jualakun.php" class="nav-link active">Jual Akun</a>
                </li>
                <li class="nav-item ms-lg-2">
                    <form action="<?= BASE_URL ?>/pelanggan/jualakun.php" method="POST" class="d-inline">
                        <button type="submit" name="logout" id="logout" class="btn btn-logout">Logout</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- KONTEN JUAL AKUN -->
<div class="container my-5" style="max-width: 760px;">
    <div class="mb-3">
        <a href="<?= htmlspecialchars($home_url, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-outline-secondary btn-sm">&larr; Kembali ke Beranda</a>
    </div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-dark text-white p-4">
            <h4 class="fw-bold mb-1">Jual Akun Game</h4>
            <p class="mb-0 small opacity-75">Ikuti panduan berikut untuk menjual akun game kamu melalui Admin AMP STORE.</p>
        </div>
        <div class="card-body p-4">
            <h5 class="fw-bold text-dark mb-3">Cara Jual Akun</h5>
            <ol class="ps-3 mb-4 text-dark">
                <li class="mb-3">
                    <strong>Siapkan Detail Akun</strong><br>
                    <span class="text-muted small">Catat jenis game (Mobile Legends, Free Fire, atau eFootball), rank/level, jumlah skin atau item unggulan, status bind akun, serta harga yang kamu tawarkan.</span>
                </li>
                <li class="mb-3">
                    <strong>Siapkan Screenshot Akun</strong><br>
                    <span class="text-muted small">Ambil tangkapan layar profil akun, koleksi skin/hero/skuad, dan informasi penting lainnya sebagai bukti keaslian akun.</span>
                </li>
                <li class="mb-0">
                    <strong>Hubungi Admin via WhatsApp</strong><br>
                    <span class="text-muted small">Kirimkan detail dan screenshot akun ke Admin AMP STORE melalui tombol WhatsApp di bawah ini untuk proses verifikasi dan kesepakatan harga.</span>
                </li>
            </ol>

            <div class="alert alert-info rounded-3 small mb-4">
                Pastikan data akun yang dikirimkan lengkap dan sesuai agar proses pengecekan oleh admin berjalan cepat dan aman.
            </div>

            <a href="<?= $link_wa; ?>" target="_blank" rel="noopener" class="btn btn-success w-100 fw-bold py-2">
                Hubungi Admin via WhatsApp (+62 822-8253-1465)
            </a>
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
