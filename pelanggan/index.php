<?php
    session_start();
    include dirname(__DIR__) . "/bin/database.php";
    require_once dirname(__DIR__) . "/bin/auth.php";
    require_login();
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
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item">
                    <span class="nav-username"><?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></span>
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
                    <a href="<?= BASE_URL ?>/pelanggan/updateuser.php" class="nav-link">Informasi Pribadi</a>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>/pelanggan/jualakun.php" class="nav-link">Jual Akun</a>
                </li>
                <li class="nav-item ms-lg-2">
                    <form action="<?= BASE_URL ?>/pelanggan/index.php" method="POST" class="d-inline">
                        <button type="submit" name="logout" id="logout" class="btn btn-logout">Logout</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- CAROUSEL -->
<section class="container-fluid px-0">
    <div id="carouselAmp" class="carousel slide" data-bs-ride="carousel" data-bs-interval="4000" data-bs-pause="hover">
        <video class="carousel-bg-video" autoplay muted loop playsinline aria-hidden="true">
            <source src="<?= BASE_URL ?>/bin/bg/bgcaro.mp4" type="video/mp4">
        </video>
        <div class="carousel-inner">
            <div class="carousel-item active">
                <img src="<?= BASE_URL ?>/bin/carousel/1.jpeg" class="d-block w-100" alt="AMP STORE" decoding="async" fetchpriority="high">
            </div>
            <div class="carousel-item">
                <img src="<?= BASE_URL ?>/bin/carousel/2.jpeg" class="d-block w-100" alt="Mobile Legends" loading="lazy" decoding="async">
            </div>
            <div class="carousel-item">
                <img src="<?= BASE_URL ?>/bin/carousel/3.jpeg" class="d-block w-100" alt="Free Fire" loading="lazy" decoding="async">
            </div>
            <div class="carousel-item">
                <img src="<?= BASE_URL ?>/bin/carousel/4.jpeg" class="d-block w-100" alt="eFootball" loading="lazy" decoding="async">
            </div>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#carouselAmp" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Previous</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#carouselAmp" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Next</span>
        </button>
    </div>
</section>

<!-- PILIHAN GAME -->
<section class="container-fluid game-section game-section-user">
    <div class="text-center mb-4">
        <h2 class="section-title">Pilih Game Favoritmu</h2>
        <p class="section-subtitle">Temukan berbagai akun game yang tersedia di AMP STORE.</p>
    </div>
    <div class="row g-4 justify-content-center game-container">
        <!-- MOBILE LEGENDS -->
        <div class="col-12 col-md-4 d-flex justify-content-center">
            <a href="<?= BASE_URL ?>/pelanggan/games/mlbb.php" class="game-link">
                <div class="game-card">
                    <img src="https://tse3.mm.bing.net/th/id/OIP.nSUOZ6LhpV6FB1EeJK8FpwHaHa?r=0&pid=Api&h=220&P=0" alt="Mobile Legends" class="kategorigambar" loading="lazy" decoding="async">
                    <h5>Mobile Legends</h5>
                    <p>Lihat akun Mobile Legends</p>
                </div>
            </a>
        </div>
        <!-- FREE FIRE -->
        <div class="col-12 col-md-4 d-flex justify-content-center">
            <a href="<?= BASE_URL ?>/pelanggan/games/freefire.php" class="game-link">
                <div class="game-card">
                    <img src="https://tse4.mm.bing.net/th/id/OIP.u4tJT--GFtBwf_pOFq5YHQHaHa?r=0&pid=Api&h=220&P=0" alt="Free Fire" class="kategorigambar" loading="lazy" decoding="async">
                    <h5>Free Fire</h5>
                    <p>Lihat akun Free Fire</p>
                </div>
            </a>
        </div>
        <!-- eFOOTBALL -->
        <div class="col-12 col-md-4 d-flex justify-content-center">
            <a href="<?= BASE_URL ?>/pelanggan/games/efootball.php" class="game-link">
                <div class="game-card">
                    <img src="https://tse3.mm.bing.net/th/id/OIP.zqDm3Dh3pFjrPh_ytg_tmAHaHa?r=0&pid=Api&h=220&P=0" alt="eFootball" class="kategorigambar" loading="lazy" decoding="async">
                    <h5>eFootball</h5>
                    <p>Lihat akun eFootball</p>
                </div>
            </a>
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