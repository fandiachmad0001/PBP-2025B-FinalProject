<?php
session_start();
require_once dirname(__DIR__, 2) . "/bin/database.php";
require_once dirname(__DIR__, 2) . "/bin/auth.php";

$username = $_SESSION['username'] ?? null;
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

// Ambil nilai filter dari GET
$cari_judul  = trim((string) ($_GET['cari'] ?? ''));
$filter_rank = trim((string) ($_GET['rank'] ?? ''));

$harga_min_raw = trim((string) ($_GET['harga_min'] ?? ''));
$harga_max_raw = trim((string) ($_GET['harga_max'] ?? ''));
$skin_min_raw  = trim((string) ($_GET['skin_min'] ?? ''));
$skin_max_raw  = trim((string) ($_GET['skin_max'] ?? ''));

$harga_min = ($harga_min_raw !== '' && is_numeric($harga_min_raw)) ? max(0, (int) $harga_min_raw) : null;
$harga_max = ($harga_max_raw !== '' && is_numeric($harga_max_raw)) ? max(0, (int) $harga_max_raw) : null;
$skin_min  = ($skin_min_raw !== '' && is_numeric($skin_min_raw)) ? max(0, (int) $skin_min_raw) : null;
$skin_max  = ($skin_max_raw !== '' && is_numeric($skin_max_raw)) ? max(0, (int) $skin_max_raw) : null;

$where_clauses = ["status = 'tersedia'"];

if ($cari_judul !== '') {
    $cari_esc = mysqli_real_escape_string($koneksi, $cari_judul);
    $where_clauses[] = "judul LIKE '%$cari_esc%'";
}

if ($filter_rank !== '') {
    $rank_esc = mysqli_real_escape_string($koneksi, $filter_rank);
    $where_clauses[] = "rank = '$rank_esc'";
}

if ($harga_min !== null) {
    $where_clauses[] = "harga >= " . $harga_min;
}
if ($harga_max !== null) {
    $where_clauses[] = "harga <= " . $harga_max;
}

if ($skin_min !== null) {
    $where_clauses[] = "jumlah_skin >= " . $skin_min;
}
if ($skin_max !== null) {
    $where_clauses[] = "jumlah_skin <= " . $skin_max;
}

$sql = "SELECT * FROM ml";
if (!empty($where_clauses)) {
    $sql .= " WHERE " . implode(" AND ", $where_clauses);
}
$sql .= " ORDER BY id_ml DESC";

$data = mysqli_query($koneksi, $sql);

$ada_filter_aktif = (
    $cari_judul !== '' ||
    $filter_rank !== '' ||
    $harga_min !== null ||
    $harga_max !== null ||
    $skin_min !== null ||
    $skin_max !== null
);

$id_akun = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$akun = null;
if ($id_akun > 0) {
    $query_detail = mysqli_query($koneksi, "SELECT * FROM ml WHERE id_ml = $id_akun LIMIT 1");
    if ($query_detail && mysqli_num_rows($query_detail) > 0) {
        $akun = mysqli_fetch_assoc($query_detail);
    }
}

$status_akun = $akun ? strtolower(trim((string) ($akun['status'] ?? 'tersedia'))) : 'tersedia';
$akun_tidak_tersedia = $status_akun !== 'tersedia';
$pesan_error = null;


$daftar_file = [];
if ($akun) {
    $raw_gambar = $akun['gambar'] ?? '';
    $decoded    = json_decode($raw_gambar, true);
    if (is_array($decoded)) {
        $daftar_file = $decoded;
    } elseif (!empty($raw_gambar)) {
        $daftar_file = [$raw_gambar];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/bin/logo/logo.png">
    <title><?= $akun ? htmlspecialchars($akun['judul'], ENT_QUOTES, 'UTF-8') . ' - ' : ''; ?>AMP STORE MLBB</title>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/css/game.css?v=20261213" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/tailwind.css?v=20261213" rel="stylesheet">
    <style>
        .foto-utama-detail {
            width: 100%;
            height: 360px;
            object-fit: cover;
        }
        .thumb-galeri {
            width: 100%;
            height: 82px;
            object-fit: cover;
            cursor: pointer;
            transition: transform 0.15s ease, opacity 0.15s ease;
        }
        .thumb-galeri:hover {
            transform: scale(1.03);
            opacity: 0.9;
        }
    </style>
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
                <?php if ($username): ?>
                <li class="nav-item">
                    <span class="nav-username"><?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></span>
                </li>
                <?php endif; ?>
                <li class="nav-item">
                    <form action="" method="POST" class="d-inline">
                        <button type="submit" name="home" class="nav-link">Home</button>
                    </form>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Game</a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item active" aria-current="true" href="<?= BASE_URL ?>/item/mlbb/mlbb.php">Mobile Legends</a></li>
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/item/freefire/freefire.php">Free Fire</a></li>
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/item/efootball/efootball.php">eFootball</a></li>
                    </ul>
                </li>
                <?php if ($username && get_user_role() === 'pelanggan'): ?>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>/pelanggan/updateuser.php" class="nav-link">Informasi Pribadi</a>
                </li>
                <?php endif; ?>
                <?php if ($username): ?>
                <li class="nav-item">
                    <form action="" method="POST" class="d-inline">
                        <button type="submit" name="logout" id="logout" class="btn btn-logout">Logout</button>
                    </form>
                </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<div class="container my-5">
    <?php if ($akun && $status_akun === 'pending'): ?>
        <div class="alert alert-warning rounded-4" role="alert">
            Akun sedang diproses oleh pembeli lain.
            <a href="mlbb.php" class="alert-link">Kembali ke katalog</a>
        </div>
    <?php elseif ($akun && $status_akun === 'terjual'): ?>
        <div class="alert alert-danger rounded-4" role="alert">
            Akun ini sudah terjual.
            <a href="mlbb.php" class="alert-link">Kembali ke katalog</a>
        </div>
    <?php elseif ($akun): ?>
        <?php
        $foto_pertama = htmlspecialchars(basename((string) ($daftar_file[0] ?? '')), ENT_QUOTES, 'UTF-8');
        $src_utama    = $foto_pertama !== ''
            ? BASE_URL . "/bin/img_stok/mlbb/" . $foto_pertama
            : BASE_URL . "/bin/logo/logo.png";

        $deskripsi_wa = preg_replace('/\s+/', ' ', trim((string) ($akun['deskripsi'] ?? '')));
        $deskripsi_wa = $deskripsi_wa !== '' ? mb_strimwidth($deskripsi_wa, 0, 120, '...') : '-';
        $teks_wa = urlencode(
            "Halo Admin AMP STORE, saya ingin menanyakan ketersediaan akun MLBB berikut:\n" .
            "• ID Akun: #" . (int) $akun['id_ml'] . "\n" .
            "• Judul Akun: " . (trim((string) ($akun['judul'] ?? '')) !== '' ? trim((string) $akun['judul']) : 'Akun MLBB') . "\n" .
            "• Deskripsi: " . $deskripsi_wa . "\n" .
            "• Harga: Rp " . number_format((float) $akun['harga'], 0, ',', '.') .
            "\nMohon info apakah akun ini masih tersedia? Terima kasih."
        );
        $link_wa = "https://wa.me/6282282531465?text=" . $teks_wa;
        ?>

        <div class="mb-3">
            <a href="mlbb.php" class="btn btn-outline-secondary btn-sm">&larr; Lihat Semua Akun MLBB</a>
        </div>

        <?php if ($pesan_error): ?>
            <div class="alert alert-danger rounded-3"><?= htmlspecialchars($pesan_error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>


        <div class="row g-4">
            <!-- Kolom Kiri: Galeri & Detail Item -->
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="p-4 bg-light border-bottom">
                        <img id="gambarPreview" src="<?= $src_utama; ?>" alt="<?= htmlspecialchars($akun['judul'], ENT_QUOTES, 'UTF-8'); ?>" class="foto-utama-detail rounded-3 border">

                        <?php if (count($daftar_file) > 1): ?>
                            <div class="row row-cols-4 row-cols-sm-5 g-2 mt-3">
                                <?php foreach ($daftar_file as $file):
                                    $file_aman = htmlspecialchars(basename((string) $file), ENT_QUOTES, 'UTF-8');
                                    if ($file_aman === '') continue;
                                    $url_file = BASE_URL . "/bin/img_stok/mlbb/" . $file_aman;
                                ?>
                                <div class="col">
                                    <img src="<?= $url_file; ?>" alt="Foto Akun" class="thumb-galeri rounded-2 border" onclick="document.getElementById('gambarPreview').src='<?= $url_file; ?>'">
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="card-body p-4">
                        <div class="mb-2">
                            <span class="badge bg-info text-dark">Rank: <?= htmlspecialchars($akun['rank'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="badge bg-secondary">Jumlah Skin: <?= (int) $akun['jumlah_skin']; ?></span>
                        </div>

                        <h3 class="fw-bold mb-2"><?= htmlspecialchars($akun['judul'], ENT_QUOTES, 'UTF-8'); ?></h3>
                        <div class="fs-4 fw-bold text-success mb-4">
                            Rp <?= number_format((float) $akun['harga'], 0, ',', '.'); ?>
                        </div>

                        <h6 class="fw-bold">Deskripsi & Spesifikasi Akun</h6>
                        <p class="text-muted mb-0"><?= nl2br(htmlspecialchars($akun['deskripsi'], ENT_QUOTES, 'UTF-8')); ?></p>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Panel Pembelian -->
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-dark text-white fw-bold py-3 rounded-top-4">
                        Pembelian Akun
                    </div>
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
                            <span class="text-muted">Harga Akun</span>
                            <span class="fs-5 fw-bold text-success">Rp <?= number_format((float) $akun['harga'], 0, ',', '.'); ?></span>
                        </div>

                        <form action="<?= BASE_URL ?>/bin/pembayaran.php" method="POST">
    <input type="hidden" name="jenis_game" value="ml">
    <input type="hidden" name="id_produk" value="<?= (int) $akun['id_ml']; ?>">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Nama Lengkap / Nickname</label>
                                <input type="text" name="nama_pembeli" class="form-control" placeholder="Masukkan nama kamu" value="<?= htmlspecialchars($_POST['nama_pembeli'] ?? ($_SESSION['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Email</label>
                                <input type="email" name="email_pembeli" class="form-control" placeholder="Masukkan email" value="<?= htmlspecialchars($_POST['email_pembeli'] ?? ($_SESSION['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Nomor WhatsApp</label>
                                <input type="text" name="kontak_wa" class="form-control" placeholder="Contoh: 081234567890" value="<?= htmlspecialchars($_POST['kontak_wa'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-semibold">Metode Pembayaran</label>
                                <select name="metode_bayar" class="form-select" required>
                                    <option value="">-- Pilih Metode Pembayaran --</option>
                                    <option value="QRIS" <?= (($_POST['metode_bayar'] ?? '') === 'QRIS') ? 'selected' : ''; ?>>QRIS</option>
                                    <option value="Transfer Bank" <?= (($_POST['metode_bayar'] ?? '') === 'Transfer Bank') ? 'selected' : ''; ?>>Transfer Bank</option>
                                    <option value="E-Wallet (DANA / OVO / GoPay)" <?= (($_POST['metode_bayar'] ?? '') === 'E-Wallet (DANA / OVO / GoPay)') ? 'selected' : ''; ?>>E-Wallet (DANA / OVO / GoPay)</option>
                                </select>
                            </div>

                            <?php if (is_logged_in()): ?>
                            <button type="submit" class="btn btn-outline-primary w-100 fw-bold py-2 mb-2">
                                Beli Sekarang
                            </button>
                            <?php else: ?>
                            <a href="<?= BASE_URL ?>/login.php" class="btn btn-primary w-100 fw-bold py-2 mb-2">
                                Login untuk Membeli
                            </a>
                            <?php endif; ?>
                            <a href="<?= $link_wa; ?>" target="_blank" rel="noopener" class="btn btn-outline-success w-100 fw-semibold py-2">
                                Chat Admin via WhatsApp
                            </a>
                        </form>

                        <p class="small text-muted mt-3 mb-0">
                            Data login akun (email &amp; password) akan diberikan oleh admin setelah pembayaran terkonfirmasi.
                        </p>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- Tampilan jika ?id= tidak disertakan atau tidak ditemukan -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h3 class="fw-bold mb-1">Akun Mobile Legends (MLBB)</h3>
                <p class="text-muted small mb-0">Pilih akun untuk melihat detail lengkap, galeri foto, dan melakukan pembelian.</p>
            </div>
        </div>

        <!-- Form Filter: Jenis Akun (Dropdown), Rentang Harga, & Rentang Jumlah Skin -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4">
                <form method="GET" action="" class="row g-3 align-items-end">
                    <div class="col-md-6 col-lg-3">
                        <label class="form-label small fw-semibold">Cari Judul Akun</label>
                        <input type="text" name="cari" class="form-control" placeholder="Contoh: Sultan Ex Mythic" value="<?= htmlspecialchars($cari_judul, ENT_QUOTES, 'UTF-8'); ?>">
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label small fw-semibold">Jenis Akun (Rank)</label>
                        <select name="rank" class="form-select">
                            <option value="">-- Semua Jenis Akun --</option>
                            <?php
                            $daftar_rank = ['Epic', 'Legend', 'Mythic', 'Mythical Honor', 'Mythical Glory', 'Mythical Immortal'];
                            foreach ($daftar_rank as $r_opt):
                                $selected = ($filter_rank === $r_opt) ? 'selected' : '';
                            ?>
                                <option value="<?= htmlspecialchars($r_opt, ENT_QUOTES, 'UTF-8'); ?>" <?= $selected; ?>>
                                    <?= htmlspecialchars($r_opt, ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label small fw-semibold">Rentang Harga (Rp)</label>
                        <div class="input-group">
                            <input type="number" name="harga_min" class="form-control" min="0" step="1000" placeholder="Min" value="<?= $harga_min !== null ? $harga_min : ''; ?>">
                            <span class="input-group-text">-</span>
                            <input type="number" name="harga_max" class="form-control" min="0" step="1000" placeholder="Max" value="<?= $harga_max !== null ? $harga_max : ''; ?>">
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label small fw-semibold">Rentang Jumlah Skin</label>
                        <div class="input-group">
                            <input type="number" name="skin_min" class="form-control" min="0" placeholder="Min" value="<?= $skin_min !== null ? $skin_min : ''; ?>">
                            <span class="input-group-text">-</span>
                            <input type="number" name="skin_max" class="form-control" min="0" placeholder="Max" value="<?= $skin_max !== null ? $skin_max : ''; ?>">
                        </div>
                    </div>

                    <div class="col-12 d-flex flex-wrap justify-content-end gap-2 pt-1">
                        <?php if ($ada_filter_aktif): ?>
                            <a href="mlbb.php" class="btn btn-outline-secondary fw-semibold">Reset Filter</a>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary fw-semibold px-4">Terapkan Filter</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Daftar Card -->
        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
            <?php
            if ($data && mysqli_num_rows($data) > 0) {
                while ($row = mysqli_fetch_assoc($data)) {
                    $id_row     = (int) $row['id_ml'];
                    $raw_gambar = $row['gambar'] ?? '';

                    $daftar_file = json_decode($raw_gambar, true);
                    if (!is_array($daftar_file)) {
                        $daftar_file = !empty($raw_gambar) ? [$raw_gambar] : [];
                    }

                    // Foto pertama sebagai poster card
                    $foto_pertama = $daftar_file[0] ?? '';
                    $gambar_aman  = htmlspecialchars(basename((string) $foto_pertama), ENT_QUOTES, 'UTF-8');
                    $jumlah_foto  = count($daftar_file);
                    $src_poster   = $gambar_aman !== ''
                        ? BASE_URL . "/bin/img_stok/mlbb/" . $gambar_aman
                        : BASE_URL . "/bin/logo/logo.png";
            ?>
            <div class="col">
                <a href="mlbb.php?id=<?= $id_row; ?>" class="card-link-wrapper">
                    <div class="card card-stok h-100 border rounded-4 overflow-hidden shadow-sm">
                        <div class="position-relative">
                            <img src="<?= $src_poster; ?>" class="card-img-top poster-stok" alt="<?= htmlspecialchars($row['judul'], ENT_QUOTES, 'UTF-8'); ?>" loading="lazy" decoding="async">
                            <?php if ($jumlah_foto > 1): ?>
                                <span class="badge bg-dark position-absolute top-0 end-0 m-2">+<?= $jumlah_foto - 1; ?> foto</span>
                            <?php endif; ?>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <div class="mb-2">
                                <span class="badge bg-info text-dark">Rank: <?= htmlspecialchars($row['rank'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="badge bg-secondary">Skin: <?= (int) $row['jumlah_skin']; ?></span>
                            </div>
                            <h6 class="card-title fw-bold mb-2">
                                <?= htmlspecialchars($row['judul'], ENT_QUOTES, 'UTF-8'); ?>
                            </h6>
                            <div class="fw-bold text-success fs-6 mt-auto">
                                Rp <?= number_format((float) $row['harga'], 0, ',', '.'); ?>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
            <?php
                }
            } else {
                echo "<div class='col-12'><div class='text-center text-muted py-5'>Tidak ada akun MLBB yang sesuai dengan filter.</div></div>";
            }
            ?>
        </div>
    <?php endif; ?>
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