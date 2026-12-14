<?php
session_start();
require_once dirname(__DIR__, 2) . "/bin/database.php";
require_once dirname(__DIR__, 2) . "/bin/auth.php";
require_once dirname(__DIR__, 2) . "/bin/midtrans.php";
require_once dirname(__DIR__, 2) . "/bin/email.php";
require_once dirname(__DIR__, 2) . "/bin/pemesanan.php";
require_admin();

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

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Batalkan pemesanan yang masih Diproses
$pesan_cancel = '';
$tipe_pesan_cancel = '';
if (isset($_POST['cancel_pemesanan'])) {
    $order_id_cancel = trim((string) ($_POST['order_id'] ?? ''));

    $stmtCek = mysqli_prepare(
        $koneksi,
        "SELECT p.status_pemesanan, t.status_transaksi, t.transaction_id
         FROM pemesanan p
         JOIN transaksi t ON t.id_transaksi = p.id_transaksi
         WHERE p.order_id = ? AND p.jenis_game = 'pes' LIMIT 1"
    );
    $rowCancel = null;
    if ($stmtCek) {
        mysqli_stmt_bind_param($stmtCek, 's', $order_id_cancel);
        mysqli_stmt_execute($stmtCek);
        $resCek = mysqli_stmt_get_result($stmtCek);
        $rowCancel = $resCek ? mysqli_fetch_assoc($resCek) : null;
        mysqli_stmt_close($stmtCek);
    }

    if (!$rowCancel) {
        $pesan_cancel = 'Pemesanan tidak ditemukan.';
        $tipe_pesan_cancel = 'danger';
    } elseif ($rowCancel['status_pemesanan'] !== 'Diproses') {
        $pesan_cancel = 'Pemesanan ini sudah tidak dalam status Diproses dan tidak dapat dibatalkan lagi.';
        $tipe_pesan_cancel = 'warning';
    } else {
        // Periksa status sebenarnya ke Midtrans sebelum membatalkan
        $sudahBerhasil = false;
        $transactionIdApi = (string) ($rowCancel['transaction_id'] ?? '');
        try {
            $statusApi = \Midtrans\Transaction::status($order_id_cancel);
            $rawStatus = strtolower((string) ($statusApi->transaction_status ?? ''));
            if ($rawStatus === 'settlement'
                || ($rawStatus === 'capture' && strtolower((string) ($statusApi->fraud_status ?? '')) === 'accept')) {
                $sudahBerhasil = true;
                if (!empty($statusApi->transaction_id)) {
                    $transactionIdApi = (string) $statusApi->transaction_id;
                }
            }
        } catch (Throwable $e) {
            error_log('Admin cek status sebelum batal: ' . $e->getMessage());
        }

        if ($sudahBerhasil) {
            $stmtBerhasil = mysqli_prepare(
                $koneksi,
                "UPDATE transaksi SET status_transaksi = 'Berhasil', transaction_id = ? WHERE order_id = ?"
            );
            if ($stmtBerhasil) {
                mysqli_stmt_bind_param($stmtBerhasil, 'ss', $transactionIdApi, $order_id_cancel);
                mysqli_stmt_execute($stmtBerhasil);
                mysqli_stmt_close($stmtBerhasil);
            }
            perbarui_status_pemesanan($koneksi, $order_id_cancel, 'Selesai');
            kirim_detail_akun_untuk_order($koneksi, $order_id_cancel);

            $pesan_cancel = 'Transaksi ternyata sudah Berhasil di Midtrans, jadi tidak dapat dibatalkan. Pemesanan ditandai Selesai dan detail akun dikirim.';
            $tipe_pesan_cancel = 'warning';
        } else {
            $expireOk = false;
            try {
                $respExpire = \Midtrans\Transaction::expire($order_id_cancel);
                $expireOk = in_array((string) ($respExpire->status_code ?? '200'), ['200', '201'], true);
            } catch (Throwable $e) {
                error_log('Admin expire transaksi gagal: ' . $e->getMessage());
            }

            $stmtBatal = mysqli_prepare(
                $koneksi,
                "UPDATE transaksi SET status_transaksi = 'Gagal' WHERE order_id = ? AND status_transaksi = 'Pending'"
            );
            if ($stmtBatal) {
                mysqli_stmt_bind_param($stmtBatal, 's', $order_id_cancel);
                mysqli_stmt_execute($stmtBatal);
                mysqli_stmt_close($stmtBatal);
            }

            perbarui_status_pemesanan($koneksi, $order_id_cancel, 'Dibatalkan');
            kembalikan_stok_untuk_order($koneksi, $order_id_cancel);

            $pesan_cancel = 'Pemesanan berhasil dibatalkan dan stok dikembalikan menjadi tersedia.';
            if (!$expireOk) {
                $pesan_cancel .= ' Catatan: pemberitahuan expire ke Midtrans gagal, periksa log server.';
            }
            $tipe_pesan_cancel = 'success';
        }
    }
}

// Ambil pemesanan yang sedang Diproses untuk game ini, kedaluwarsa terdekat di atas
$resPending = mysqli_query(
    $koneksi,
    "SELECT p.order_id, p.produk_pembelian, p.id_produk, p.total_harga,
            p.kedaluwarsa_at, p.dibuat_at,
            COALESCE(NULLIF(p.email_pembeli, ''), a.email) AS email_tujuan,
            a.username, t.metode_pembayaran, t.status_transaksi
     FROM pemesanan p
     JOIN akun a ON a.id_akun = p.id_pembeli
     JOIN transaksi t ON t.id_transaksi = p.id_transaksi
     WHERE p.jenis_game = 'pes' AND p.status_pemesanan = 'Diproses'
     ORDER BY p.kedaluwarsa_at ASC, p.dibuat_at ASC"
);
$jumlahDiproses = ($resPending && mysqli_num_rows($resPending) > 0) ? mysqli_num_rows($resPending) : 0;
if ($resPending) {
    mysqli_data_seek($resPending, 0);
}

// Ambil semua riwayat pemesanan game ini
$resRiwayat = mysqli_query(
    $koneksi,
    "SELECT p.order_id, p.produk_pembelian, p.id_produk, p.total_harga,
            p.status_pemesanan, p.kedaluwarsa_at, p.dibuat_at,
            COALESCE(NULLIF(p.email_pembeli, ''), a.email) AS email_tujuan,
            a.username, t.metode_pembayaran, t.status_transaksi
     FROM pemesanan p
     JOIN akun a ON a.id_akun = p.id_pembeli
     JOIN transaksi t ON t.id_transaksi = p.id_transaksi
     WHERE p.jenis_game = 'pes'
     ORDER BY p.dibuat_at DESC, p.id_pemesanan DESC"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/bin/logo/logo.png">
    <title>AMP STORE - Pemesanan eFootball</title>
    <?php if ($jumlahDiproses > 0): ?>
    <meta http-equiv="refresh" content="60">
    <?php endif; ?>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/css/admin.css?v=20261213" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/tailwind.css?v=20261213" rel="stylesheet">
</head>
<body class="admin-page">

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark navbar-amp sticky-top" id="navbar">
    <div class="container-fluid px-4">
        <a href="<?= htmlspecialchars($home_url, ENT_QUOTES, 'UTF-8'); ?>" class="navbar-brand logo-link">
            <img src="<?= BASE_URL ?>/bin/logo/logo.png" alt="AMP STORE" class="logo-amp">
        </a>
        <h1 id="namanav">ADMIN AMP STORE</h1>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMenu" aria-controls="navbarMenu" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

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
                        <li><a class="dropdown-item active" aria-current="true" href="<?= BASE_URL ?>/admin/pemesanan/efootball.php">eFootball</a></li>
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

<!-- PEMESANAN -->
<div class="container my-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h5 class="fw-bold mb-0">Pemesanan eFootball</h5>
    </div>

    <?php if ($pesan_cancel !== ''): ?>
        <div class="alert alert-<?= e($tipe_pesan_cancel); ?> rounded-3"><?= e($pesan_cancel); ?></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="card-header bg-dark text-white fw-bold py-3">
            Sedang Diproses (<?= (int) $jumlahDiproses; ?>)
        </div>
        <div class="card-body p-4">
            <?php if ($resPending && mysqli_num_rows($resPending) > 0): ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Pembeli</th>
                            <th>Akun Game</th>
                            <th>Total</th>
                            <th>Checkout</th>
                            <th>Sisa Waktu</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($resPending)): ?>
                        <?php
                            $batas = !empty($row['kedaluwarsa_at'])
                                ? strtotime((string) $row['kedaluwarsa_at'])
                                : strtotime((string) $row['dibuat_at']) + 86400;
                            $sisaDetik = $batas - time();
                            if ($sisaDetik <= 0) {
                                $sisaTeks = 'Sudah lewat masa pembayaran';
                            } else {
                                $totalJam = (int) floor($sisaDetik / 3600);
                                $menit = (int) floor(($sisaDetik % 3600) / 60);
                                $hari = (int) floor($totalJam / 24);
                                $sisaTeks = $hari > 0
                                    ? $hari . ' hari ' . ($totalJam % 24) . ' jam'
                                    : $totalJam . ' jam ' . $menit . ' menit';
                            }
                        ?>
                        <tr>
                            <td><?= e($row['order_id']); ?></td>
                            <td>
                                <?= e($row['username']); ?><br>
                                <small class="text-muted"><?= e($row['email_tujuan']); ?></small>
                            </td>
                            <td>
                                <?= e($row['produk_pembelian']); ?>
                                <?php if (!empty($row['id_produk'])): ?>
                                    <br><small class="text-muted">#<?= e($row['id_produk']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>Rp <?= number_format((float) $row['total_harga'], 0, ',', '.'); ?></td>
                            <td><?= e(date('d-m-Y H:i', strtotime((string) $row['dibuat_at']))); ?></td>
                            <td><span class="badge bg-warning text-dark"><?= e($sisaTeks); ?></span></td>
                            <td>
                                <form method="POST" action="" onsubmit="return confirm('Batalkan pemesanan ini? Stok akan dikembalikan menjadi tersedia.');">
                                    <input type="hidden" name="order_id" value="<?= e($row['order_id']); ?>">
                                    <button type="submit" name="cancel_pemesanan" class="btn btn-danger btn-sm fw-semibold">Batalkan</button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center text-muted py-4">Tidak ada pemesanan yang sedang diproses.</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-dark text-white fw-bold py-3">
            Riwayat Pemesanan
        </div>
        <div class="card-body p-4">
            <?php if ($resRiwayat && mysqli_num_rows($resRiwayat) > 0): ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Pembeli</th>
                            <th>Akun Game</th>
                            <th>Metode</th>
                            <th>Total</th>
                            <th>Checkout</th>
                            <th>Status Pemesanan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($resRiwayat)): ?>
                        <?php
                            $badgeStatus = match ($row['status_pemesanan']) {
                                'Selesai' => 'bg-success',
                                'Dibatalkan' => 'bg-danger',
                                default => 'bg-warning text-dark',
                            };
                        ?>
                        <tr>
                            <td><?= e($row['order_id']); ?></td>
                            <td>
                                <?= e($row['username']); ?><br>
                                <small class="text-muted"><?= e($row['email_tujuan']); ?></small>
                            </td>
                            <td>
                                <?= e($row['produk_pembelian']); ?>
                                <?php if (!empty($row['id_produk'])): ?>
                                    <br><small class="text-muted">#<?= e($row['id_produk']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= e($row['metode_pembayaran']); ?></td>
                            <td>Rp <?= number_format((float) $row['total_harga'], 0, ',', '.'); ?></td>
                            <td><?= e(date('d-m-Y H:i', strtotime((string) $row['dibuat_at']))); ?></td>
                            <td><span class="badge <?= e($badgeStatus); ?>"><?= e($row['status_pemesanan']); ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center text-muted py-4">Belum ada riwayat pemesanan.</div>
            <?php endif; ?>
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
