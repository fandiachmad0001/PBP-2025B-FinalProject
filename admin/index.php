<?php
    session_start();
    include dirname(__DIR__) . "/bin/database.php";
    require_once dirname(__DIR__) . "/bin/auth.php";
    require_admin();
    $username = $_SESSION['username'] ?? '';
    $home_url = get_home_url();

    if(isset($_POST["logout"])){
        session_unset();
        session_destroy();
        header('location: ' . BASE_URL . '/index.php');
        exit;
    }

    if(isset($_POST["home"])){
        header('location: ' . $home_url);
        exit;
    }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/bin/logo/logo.png">
    <title>AMP STORE</title>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/css/admin.css?v=20261213" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/tailwind.css?v=20261213" rel="stylesheet">
</head>
<body class="admin-page">

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark navbar-amp sticky-top" id="navbar">
    <div class="container-fluid px-4">

        <!-- LOGO DI KIRI -->
        <a href="<?= htmlspecialchars($home_url, ENT_QUOTES, 'UTF-8'); ?>" class="navbar-brand logo-link">
            <img src="<?= BASE_URL ?>/bin/logo/logo.png" alt="AMP STORE" class="logo-amp">
        </a>
        <h1 id="namanav">ADMIN AMP STORE</h1>

        <!-- Tombol toggler (kanan) -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMenu" aria-controls="navbarMenu" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Panel menu -->
        <div class="collapse navbar-collapse" id="navbarMenu">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
                <li class="nav-item">
                    <form action="" method="POST" class="d-inline">
                        <button type="submit" name="home" class="nav-link">Home</button>
                    </form>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Lihat Stok</a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/stok/mlbb.php">Mobile Legends</a></li>
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/stok/freefire.php">Free Fire</a></li>
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/stok/efootball.php">eFootball</a></li>
                    </ul>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Tambah Stok</a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/tambah/mlbb.php">Mobile Legends</a></li>
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/tambah/freefire.php">Free Fire</a></li>
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/tambah/efootball.php">eFootball</a></li>
                    </ul>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Pemesanan</a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/pemesanan/mlbb.php">Mobile Legends</a></li>
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/pemesanan/freefire.php">Free Fire</a></li>
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/pemesanan/efootball.php">eFootball</a></li>
                    </ul>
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

<!-- PILIHAN GAME -->
<section class="container-fluid game-section">
    <div class="text-center mb-4">
        <h2 class="section-title">Stock Game</h2>
        <p class="section-subtitle">Temukan berbagai akun game yang tersedia di AMP STORE.</p>
    </div>
    <div class="row g-4 justify-content-center game-container">
        <!-- MOBILE LEGENDS -->
        <div class="col-12 col-md-4 d-flex justify-content-center">
            <div class="game-link">
                <div class="game-card">
                    <img src="https://tse3.mm.bing.net/th/id/OIP.nSUOZ6LhpV6FB1EeJK8FpwHaHa?r=0&pid=Api&h=220&P=0" alt="Mobile Legends" class="kategorigambar" loading="lazy" decoding="async">
                    <h5>Mobile Legends</h5>
                    <p>Lihat stok akun Mobile Legends</p>
                    <a href="<?= BASE_URL ?>/admin/stok/mlbb.php" class="btn btn-stock">Lihat Stock</a>
                    <a href="<?= BASE_URL ?>/admin/tambah/mlbb.php" class="btn btn-tambah-stock">Kelola Stok</a>
                </div>
            </div>
        </div>
        <!-- FREE FIRE -->
        <div class="col-12 col-md-4 d-flex justify-content-center">
            <div class="game-link">
                <div class="game-card">
                    <img src="https://tse4.mm.bing.net/th/id/OIP.u4tJT--GFtBwf_pOFq5YHQHaHa?r=0&pid=Api&h=220&P=0" alt="Free Fire" class="kategorigambar" loading="lazy" decoding="async">
                    <h5>Free Fire</h5>
                    <p>Lihat stok akun Free Fire</p>
                    <a href="<?= BASE_URL ?>/admin/stok/freefire.php" class="btn btn-stock">Lihat Stock</a>
                    <a href="<?= BASE_URL ?>/admin/tambah/freefire.php" class="btn btn-tambah-stock">Kelola Stok</a>
                </div>
            </div>
        </div>
        <!-- eFOOTBALL -->
        <div class="col-12 col-md-4 d-flex justify-content-center">
            <div class="game-link">
                <div class="game-card">
                    <img src="https://tse3.mm.bing.net/th/id/OIP.zqDm3Dh3pFjrPh_ytg_tmAHaHa?r=0&pid=Api&h=220&P=0" alt="eFootball" class="kategorigambar" loading="lazy" decoding="async">
                    <h5>eFootball</h5>
                    <p>Lihat stok akun eFootball</p>
                    <a href="<?= BASE_URL ?>/admin/stok/efootball.php" class="btn btn-stock">Lihat Stock</a>
                    <a href="<?= BASE_URL ?>/admin/tambah/efootball.php" class="btn btn-tambah-stock">Kelola Stok</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FOOTER -->
<footer class="footer-amp">
    <div class="container text-center">
        <h5>AMP STORE</h5>
        <p>Marketplace jual beli akun game.</p>
        <p class="copyright">&copy; 2026 AMP STORE. All Rights Reserved.</p>
    </div>
</footer>

<!-- BOOTSTRAP JAVASCRIPT -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" defer></script>
</body>
</html>