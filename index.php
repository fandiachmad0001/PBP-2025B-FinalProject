<?php
    session_start();
    include __DIR__ . "/bin/database.php";
    require_once __DIR__ . "/bin/auth.php";
    require_guest();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/bin/logo/logo.png">
    <title>AMP STORE</title>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Chakra+Petch:wght@400;500;600;700&family=Orbitron:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/css/user.css?v=20261213" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/tailwind.css?v=20261213" rel="stylesheet">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark navbar-amp sticky-top" id="navbar">
    <div class="container-fluid px-4">

        <!-- LOGO DI KIRI -->
        <a href="<?= BASE_URL ?>/index.php" class="navbar-brand logo-link">
            <img src="<?= BASE_URL ?>/bin/logo/logo.png" alt="AMP STORE" class="logo-amp">
        </a>
        <h1 id="namanav">AMP Store</h1>

        <!-- Tombol toggler (kanan) -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMenu" aria-controls="navbarMenu" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Panel menu -->
        <div class="collapse navbar-collapse" id="navbarMenu">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/register.php">Register</a>
                </li>
                <li class="nav-item ms-lg-2">
                    <a class="btn btn-login" href="<?= BASE_URL ?>/login.php">Login</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- CAROUSEL -->
<section class="container-fluid px-0">
    <div id="carouselAmp" class="carousel slide" data-bs-ride="carousel" data-bs-interval="4000" data-bs-pause="hover">
        <!-- Background carousel kini memakai animasi aurora dari Tailwind (assets/tailwind.css) -->
        <div class="carousel-inner">
            <div class="carousel-item active">
                <img src="<?= BASE_URL ?>/bin/carousel/1.jpeg" srcset="<?= BASE_URL ?>/bin/carousel/1-800.webp 800w, <?= BASE_URL ?>/bin/carousel/1-1600.webp 1600w" sizes="(max-width: 768px) 100vw, 1320px" class="d-block w-100" width="1600" height="615" alt="AMP STORE" decoding="async" fetchpriority="high">
            </div>
            <div class="carousel-item">
                <img src="<?= BASE_URL ?>/bin/carousel/2.jpeg" srcset="<?= BASE_URL ?>/bin/carousel/2-800.webp 800w, <?= BASE_URL ?>/bin/carousel/2-1600.webp 1600w" sizes="(max-width: 768px) 100vw, 1320px" class="d-block w-100" width="1600" height="615" alt="Mobile Legends" loading="lazy" decoding="async">
            </div>
            <div class="carousel-item">
                <img src="<?= BASE_URL ?>/bin/carousel/3.jpeg" srcset="<?= BASE_URL ?>/bin/carousel/3-800.webp 800w, <?= BASE_URL ?>/bin/carousel/3-1600.webp 1600w" sizes="(max-width: 768px) 100vw, 1320px" class="d-block w-100" width="1600" height="615" alt="Free Fire" loading="lazy" decoding="async">
            </div>
            <div class="carousel-item">
                <img src="<?= BASE_URL ?>/bin/carousel/4.jpeg" srcset="<?= BASE_URL ?>/bin/carousel/4-800.webp 800w, <?= BASE_URL ?>/bin/carousel/4-1600.webp 1600w" sizes="(max-width: 768px) 100vw, 1320px" class="d-block w-100" width="1600" height="615" alt="eFootball" loading="lazy" decoding="async">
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
            <a href="<?= BASE_URL ?>/item/mlbb/mlbb.php" class="game-link">
                <div class="game-card">
                    <img src="https://tse3.mm.bing.net/th/id/OIP.nSUOZ6LhpV6FB1EeJK8FpwHaHa?r=0&pid=Api&h=220&P=0" alt="Mobile Legends" class="kategorigambar" loading="lazy" decoding="async">
                    <h5>Mobile Legends</h5>
                    <p>Lihat akun Mobile Legends</p>
                </div>
            </a>
        </div>
        <!-- FREE FIRE -->
        <div class="col-12 col-md-4 d-flex justify-content-center">
            <a href="<?= BASE_URL ?>/item/freefire/freefire.php" class="game-link">
                <div class="game-card">
                    <img src="https://tse4.mm.bing.net/th/id/OIP.u4tJT--GFtBwf_pOFq5YHQHaHa?r=0&pid=Api&h=220&P=0" alt="Free Fire" class="kategorigambar" loading="lazy" decoding="async">
                    <h5>Free Fire</h5>
                    <p>Lihat akun Free Fire</p>
                </div>
            </a>
        </div>
        <!-- eFOOTBALL -->
        <div class="col-12 col-md-4 d-flex justify-content-center">
            <a href="<?= BASE_URL ?>/item/efootball/efootball.php" class="game-link">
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