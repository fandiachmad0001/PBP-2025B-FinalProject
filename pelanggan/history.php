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

$id_pembeli = (int) ($_SESSION['id_akun'] ?? 0);
$username   = $_SESSION['username'] ?? '';

// Ambil semua transaksi milik pembeli yang sedang login, terbaru di atas
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT order_id, produk_pembelian, tanggal_transaksi,
            metode_pembayaran, total_harga, status_transaksi
     FROM transaksi
     WHERE id_pembeli = ?
     ORDER BY tanggal_transaksi DESC, id_transaksi DESC"
);

mysqli_stmt_bind_param($stmt, "i", $id_pembeli);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Amankan output HTML
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/bin/logo/logo.png">
    <title>Riwayat Pembelian - AMP STORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/css/user.css?v=20261213" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/tailwind.css?v=20261213" rel="stylesheet">
    <style>
        /* Warna judul sama seperti halaman game (css/game.css) */
        body > .container > .d-flex h3 { color: #ffffff; }
        body > .container > .d-flex .text-muted { color: #dbeafe !important; }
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
                <li class="nav-item">
                    <span class="nav-username"><?= e($username); ?></span>
                </li>
                <li class="nav-item">
                    <form action="" method="POST" class="d-inline">
                        <button type="submit" name="home" class="nav-link">Home</button>
                    </form>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>/pelanggan/history.php" class="nav-link active">History</a>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>/pelanggan/updateuser.php" class="nav-link">Informasi Pribadi</a>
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

<!-- RIWAYAT PEMBELIAN -->
<div class="container my-5">
    <div class="mb-3">
        <a href="<?= htmlspecialchars($home_url, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-outline-secondary btn-sm">&larr; Kembali ke Beranda</a>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h3 class="fw-bold mb-1">Riwayat Pembelian</h3>
            <p class="text-muted small mb-0">Semua transaksi kamu, dari yang terbaru. Tekan Detail untuk melihat dan memeriksa status pembayaran.</p>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-body p-4">
            <?php if ($result && mysqli_num_rows($result) > 0): ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Tanggal</th>
                            <th>Metode Pembayaran</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($trx = mysqli_fetch_assoc($result)): ?>
                        <?php
                            // Warna status sama seperti di halaman hasil pembayaran
                            $status = strtolower(trim((string) $trx['status_transaksi']));

                            if (in_array($status, ['settlement', 'capture', 'success', 'berhasil', 'paid'], true)) {
                                $label_status = 'Berhasil';
                                $warna_status = '#198754';
                            } elseif (in_array($status, ['pending', 'menunggu'], true)) {
                                $label_status = 'Pending';
                                $warna_status = '#d69e00';
                            } elseif (in_array($status, ['deny', 'cancel', 'expire', 'failure', 'gagal', 'dibatalkan'], true)) {
                                $label_status = 'Gagal';
                                $warna_status = '#dc3545';
                            } else {
                                $label_status = $trx['status_transaksi'];
                                $warna_status = '#6c757d';
                            }
                        ?>
                        <tr>
                            <td><?= e($trx['produk_pembelian']); ?></td>
                            <td><?= e(date('d-m-Y', strtotime((string) $trx['tanggal_transaksi']))); ?></td>
                            <td><?= e($trx['metode_pembayaran']); ?></td>
                            <td>Rp <?= number_format((float) $trx['total_harga'], 0, ',', '.'); ?></td>
                            <td><span class="badge" style="background-color: <?= e($warna_status); ?>"><?= e($label_status); ?></span></td>
                            <td><a href="<?= BASE_URL ?>/bin/hasil_pembayaran.php?order_id=<?= e(urlencode((string) $trx['order_id'])); ?>" class="btn btn-primary btn-sm">Detail</a></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center text-muted py-4">Belum ada pembelian.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php mysqli_stmt_close($stmt); ?>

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
