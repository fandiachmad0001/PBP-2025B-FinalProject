<?php
session_start();

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/midtrans.php';
require_once __DIR__ . '/pemesanan.php';

// Pastikan pembeli sudah login
if (!is_logged_in() || empty($_SESSION['id_akun'])) {
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

// Hanya menerima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . get_home_url());
    exit;
}

// Ambil data form
$jenis_game = $_POST['jenis_game'] ?? '';
$id_produk = (int) ($_POST['id_produk'] ?? 0);
$nama_pembeli = trim($_POST['nama_pembeli'] ?? '');
$email_pembeli = strtolower(trim($_POST['email_pembeli'] ?? ''));
$kontak_wa = preg_replace('/[^0-9+]/', '', $_POST['kontak_wa'] ?? '');
$metode_bayar = trim($_POST['metode_bayar'] ?? '');

if (
    $id_produk <= 0 ||
    !in_array($jenis_game, ['ff', 'ml', 'pes'], true) ||
    $nama_pembeli === '' ||
    $email_pembeli === '' ||
    $kontak_wa === ''
) {
    exit('Data pembelian tidak lengkap.');
}

if (!filter_var($email_pembeli, FILTER_VALIDATE_EMAIL)) {
    exit('Format email pembelian tidak valid.');
}

// Pemetaan tabel game
$tabel = [
    'ff'  => ['nama' => 'ff', 'id' => 'id_ff', 'judul' => 'Judul'],
    'ml'  => ['nama' => 'ml', 'id' => 'id_ml', 'judul' => 'judul'],
    'pes' => ['nama' => 'pes', 'id' => 'id_pes', 'judul' => 'judul']
];

$info = $tabel[$jenis_game];

// Ambil produk dari database
$sql = "SELECT * FROM {$info['nama']} WHERE {$info['id']} = ? LIMIT 1";
$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, "i", $id_produk);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$produk = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$produk) {
    exit('Produk tidak ditemukan.');
}

$nama_produk = $produk[$info['judul']];
$harga = (int) round((float) $produk['harga']);

if ($harga <= 0 || $harga > 100000000) {
    exit('Harga produk tidak valid.');
}

// Akun yang sedang diproses atau sudah terjual tidak dapat dibeli lagi
$status_produk = strtolower(trim((string) ($produk['status'] ?? 'tersedia')));
if ($status_produk === 'pending') {
    exit('Akun sedang diproses oleh pembeli lain.');
}
if ($status_produk !== 'tersedia') {
    exit('Akun sudah terjual.');
}

// Tentukan metode pembayaran Midtrans
$metode_midtrans = [
    'QRIS' => ['other_qris'],
    'Transfer Bank' => ['bank_transfer'],
    'E-Wallet (DANA / OVO / GoPay)' => ['dana', 'ovo', 'gopay']
];

if (!isset($metode_midtrans[$metode_bayar])) {
    exit('Metode pembayaran tidak valid.');
}

// Ambil data akun pembeli
$id_pembeli = (int) $_SESSION['id_akun'];

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT username, email FROM akun WHERE id_akun = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "i", $id_pembeli);
mysqli_stmt_execute($stmt);

$result_akun = mysqli_stmt_get_result($stmt);
$akun_pembeli = mysqli_fetch_assoc($result_akun);
mysqli_stmt_close($stmt);

if (!$akun_pembeli) {
    exit('Data pembeli tidak ditemukan.');
}

// Buat order ID unik
$order_id = 'AMP-' . strtoupper($jenis_game) . '-' .
            time() . '-' . bin2hex(random_bytes(4));

// Klaim stok menjadi pending agar tidak dibeli pembeli lain
$stmtKlaim = mysqli_prepare(
    $koneksi,
    "UPDATE {$info['nama']} SET status = 'pending' WHERE {$info['id']} = ? AND status = 'tersedia'"
);
if (!$stmtKlaim) {
    exit('Akun sudah terjual atau sedang diproses.');
}
mysqli_stmt_bind_param($stmtKlaim, 'i', $id_produk);
mysqli_stmt_execute($stmtKlaim);
$berhasilKlaim = mysqli_stmt_affected_rows($stmtKlaim) === 1;
mysqli_stmt_close($stmtKlaim);
if (!$berhasilKlaim) {
    exit('Akun sudah terjual atau sedang diproses.');
}

// Simpan transaksi awal
$status = 'Pending';

$stmt = mysqli_prepare(
    $koneksi,
    "INSERT INTO transaksi
    (id_pembeli, produk_pembelian, metode_pembayaran,
     total_harga, email, jenis_game, id_produk, status_transaksi, order_id)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
);

mysqli_stmt_bind_param(
    $stmt,
    "issdssiss",
    $id_pembeli,
    $nama_produk,
    $metode_bayar,
    $harga,
    $email_pembeli,
    $jenis_game,
    $id_produk,
    $status,
    $order_id
);

if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);

    // Kembalikan stok karena transaksi gagal disimpan
    $stmtKembali = mysqli_prepare(
        $koneksi,
        "UPDATE {$info['nama']} SET status = 'tersedia' WHERE {$info['id']} = ? AND status = 'pending'"
    );
    if ($stmtKembali) {
        mysqli_stmt_bind_param($stmtKembali, 'i', $id_produk);
        mysqli_stmt_execute($stmtKembali);
        mysqli_stmt_close($stmtKembali);
    }

    exit('Gagal menyimpan transaksi.');
}

$idTransaksiBaru = (int) mysqli_insert_id($koneksi);
mysqli_stmt_close($stmt);

$protokol = (
    !empty($_SERVER['HTTPS']) &&
    $_SERVER['HTTPS'] !== 'off'
) ? 'https://' : 'http://';

$url_hasil = $protokol . $_SERVER['HTTP_HOST']
    . BASE_URL . '/bin/hasil_pembayaran.php';

// Siapkan data pembayaran Midtrans
$params = [
    'transaction_details' => [
        'order_id' => $order_id,
        'gross_amount' => $harga
    ],

    'item_details' => [
        [
            'id' => $jenis_game . '-' . $id_produk,
            'price' => $harga,
            'quantity' => 1,
            'name' => substr($nama_produk, 0, 50)
        ]
    ],

    'customer_details' => [
        'first_name' => $nama_pembeli,
        'email' => $email_pembeli,
        'phone' => $kontak_wa
    ],

    'callbacks' => [
    'finish' => $url_hasil
    ],

    'enabled_payments' => $metode_midtrans[$metode_bayar]
];

// Buat Snap Token
try {
    $snap = \Midtrans\Snap::createTransaction($params);

    $snap_token = $snap->token;
    $redirect_url = $snap->redirect_url;

    // Simpan Snap Token ke transaksi
    $stmt = mysqli_prepare(
        $koneksi,
        "UPDATE transaksi SET snap_token = ? WHERE order_id = ?"
    );

    mysqli_stmt_bind_param($stmt, "ss", $snap_token, $order_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Catat pemesanan untuk halaman admin
    $kedaluwarsa = !empty($snap->expiry_time)
        ? date('Y-m-d H:i:s', strtotime((string) $snap->expiry_time))
        : date('Y-m-d H:i:s', time() + 86400);
    if (!buat_pemesanan($koneksi, $idTransaksiBaru, $order_id, $id_pembeli, $email_pembeli, $jenis_game, $id_produk, $nama_produk, (float) $harga, $kedaluwarsa)) {
        error_log('Pemesanan: gagal membuat baris untuk order ' . $order_id);
    }

    // Arahkan pembeli ke halaman pembayaran
    header("Location: " . $redirect_url);
    exit;

} catch (Exception $e) {
    error_log("Midtrans Error: " . $e->getMessage());

    // Kembalikan stok karena transaksi Snap gagal dibuat
    $stmtKembali = mysqli_prepare(
        $koneksi,
        "UPDATE {$info['nama']} SET status = 'tersedia' WHERE {$info['id']} = ? AND status = 'pending'"
    );
    if ($stmtKembali) {
        mysqli_stmt_bind_param($stmtKembali, 'i', $id_produk);
        mysqli_stmt_execute($stmtKembali);
        mysqli_stmt_close($stmtKembali);
    }

    exit('Pembayaran gagal dibuat. Silakan coba kembali atau hubungi admin.');
}