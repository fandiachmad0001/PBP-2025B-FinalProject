<?php
session_start();

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/midtrans.php';
require_once __DIR__ . '/email.php';
require_once __DIR__ . '/pemesanan.php';
$home_url = get_home_url();

// Pastikan pembeli sudah login
if (!is_logged_in() || empty($_SESSION['id_akun'])) {
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

// Ambil order_id dari URL
$order_id = trim($_GET['order_id'] ?? '');

if ($order_id === '') {
    header("Location: " . $home_url);
    exit;
}

// Ambil transaksi milik pembeli yang sedang login
$id_pembeli = (int) $_SESSION['id_akun'];

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT order_id, produk_pembelian, tanggal_transaksi,
            metode_pembayaran, total_harga, status_transaksi
     FROM transaksi
     WHERE order_id = ? AND id_pembeli = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "si", $order_id, $id_pembeli);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$transaksi = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// Jika transaksi tidak ditemukan
if (!$transaksi) {
    http_response_code(404);
    exit('Transaksi tidak ditemukan.');
}

// Cek status langsung ke Midtrans kalau di database masih Pending
if (strtolower($transaksi['status_transaksi']) === 'pending') {
    try {
        $hasil = \Midtrans\Transaction::status($order_id);

        $status_baru = 'Pending';
        if ($hasil->transaction_status === 'settlement') {
            $status_baru = 'Berhasil';
        } elseif ($hasil->transaction_status === 'capture' && ($hasil->fraud_status ?? '') === 'accept') {
            $status_baru = 'Berhasil';
        } elseif (in_array($hasil->transaction_status, ['deny', 'cancel', 'expire'], true)) {
            $status_baru = 'Gagal';
        }

        if ($status_baru !== 'Pending' && (int) $hasil->gross_amount === (int) $transaksi['total_harga']) {
            $stmt = mysqli_prepare($koneksi, "UPDATE transaksi SET status_transaksi = ?, transaction_id = ? WHERE order_id = ?");
            mysqli_stmt_bind_param($stmt, "sss", $status_baru, $hasil->transaction_id, $order_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $transaksi['status_transaksi'] = $status_baru;
        }
    } catch (Exception $e) {
        error_log("Cek status Midtrans gagal: " . $e->getMessage());
    }
}

// Kirim detail akun game bila transaksi sudah Berhasil dan email belum pernah terkirim.
// Helper sendiri yang menolak pengiriman kedua, jadi aman dipanggil setiap halaman dibuka.
if (strtolower((string) $transaksi['status_transaksi']) === 'berhasil') {
    kirim_detail_akun_untuk_order($koneksi, $order_id);
} elseif (strtolower((string) $transaksi['status_transaksi']) === 'gagal') {
    kembalikan_stok_untuk_order($koneksi, $order_id);
}

// Selaraskan status pemesanan admin dengan status transaksi terbaru
perbarui_status_pemesanan(
    $koneksi,
    $order_id,
    status_pemesanan_untuk_transaksi((string) $transaksi['status_transaksi'])
);

// Amankan output HTML
function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Tentukan tampilan berdasarkan status database
$status = strtolower(trim($transaksi['status_transaksi']));

if (in_array($status, ['settlement', 'capture', 'success', 'berhasil', 'paid'], true)) {
    $judul_status = 'Pembayaran Berhasil';
    $pesan_status = 'Pembayaran kamu telah terverifikasi.';
    $warna_status = '#198754';
} elseif (in_array($status, ['pending', 'menunggu'], true)) {
    $judul_status = 'Menunggu Pembayaran';
    $pesan_status = 'Silakan selesaikan pembayaran sesuai instruksi dari Midtrans.';
    $warna_status = '#d69e00';
} elseif (in_array($status, ['deny', 'cancel', 'expire', 'failure', 'gagal', 'dibatalkan'], true)) {
    $judul_status = 'Pembayaran Belum Berhasil';
    $pesan_status = 'Pembayaran belum berhasil atau sudah kedaluwarsa.';
    $warna_status = '#dc3545';
} else {
    $judul_status = 'Status Pembayaran';
    $pesan_status = 'Status transaksi sedang diperiksa.';
    $warna_status = '#6c757d';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/bin/logo/logo.png">
    <title>Hasil Pembayaran - AMP STORE</title>
    <?php if ($status === 'pending'): ?>
    <meta http-equiv="refresh" content="10">
    <?php endif; ?>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f4f6f9;
            font-family: Arial, sans-serif;
        }

        .hasil-container {
            max-width: 600px;
            margin: 70px auto;
            padding: 30px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
        }

        .status-title {
            font-size: 25px;
            font-weight: bold;
            color: <?= json_encode($warna_status) ?>;
        }

        .detail-transaksi {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 25px;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 9px 0;
            border-bottom: 1px solid #e5e5e5;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-row span:last-child {
            text-align: right;
            overflow-wrap: anywhere;
        }
    </style>
</head>

<body>

<div class="container">
    <div class="hasil-container text-center">

        <h3 class="fw-bold mb-4">AMP STORE</h3>

        <h1 class="status-title">
            <?= e($judul_status) ?>
        </h1>

        <p class="text-muted mt-3">
            <?= e($pesan_status) ?>
        </p>

        <div class="detail-transaksi text-start">

            <h5 class="fw-bold mb-3">Detail Transaksi</h5>

            <div class="detail-row">
                <span>Order ID</span>
                <span><?= e($transaksi['order_id']) ?></span>
            </div>

            <div class="detail-row">
                <span>Produk</span>
                <span><?= e($transaksi['produk_pembelian']) ?></span>
            </div>

            <div class="detail-row">
                <span>Tanggal</span>
                <span><?= e($transaksi['tanggal_transaksi']) ?></span>
            </div>

            <div class="detail-row">
                <span>Metode Pembayaran</span>
                <span><?= e($transaksi['metode_pembayaran']) ?></span>
            </div>

            <div class="detail-row">
                <span>Total Harga</span>
                <span>
                    Rp <?= number_format((float) $transaksi['total_harga'], 0, ',', '.') ?>
                </span>
            </div>

            <div class="detail-row">
                <span>Status</span>
                <span class="fw-bold" style="color: <?= e($warna_status) ?>">
                    <?= e($transaksi['status_transaksi']) ?>
                </span>
            </div>

        </div>

        <div class="mt-4">
            <a href="<?= e($home_url) ?>" class="btn btn-primary w-100">
                Kembali ke Beranda
            </a>
        </div>

    </div>
</div>

</body>
</html>
