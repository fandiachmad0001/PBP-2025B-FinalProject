<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/midtrans.php';
require_once __DIR__ . '/email.php';
require_once __DIR__ . '/pemesanan.php';

// Terima notifikasi dari Midtrans
$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!$data || !isset(
    $data['order_id'],
    $data['status_code'],
    $data['gross_amount'],
    $data['signature_key'],
    $data['transaction_status']
)) {
    http_response_code(400);
    exit('Invalid notification');
}

// Verifikasi signature dari Midtrans.
// Model lama memakai Server Key; model baru memakai Signature Secret Key terpisah.
$serverKey = \Midtrans\Config::$serverKey;
$signatureKey = !empty($midtransSignatureKey) ? $midtransSignatureKey : $serverKey;

$payloadSignature = $data['order_id'] . $data['status_code'] . $data['gross_amount'];
$signatureValid = hash_equals(hash('sha512', $payloadSignature . $serverKey), $data['signature_key'])
    || hash_equals(hash('sha512', $payloadSignature . $signatureKey), $data['signature_key']);

if (!$signatureValid) {
    http_response_code(403);
    exit('Invalid signature');
}

// Pastikan order ID terdaftar di database
$order_id = $data['order_id'];

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT id_transaksi FROM transaksi WHERE order_id = ? LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "s", $order_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$transaksi = mysqli_fetch_assoc($result);

if (!$transaksi) {
    http_response_code(404);
    exit('Transaction not found');
}

// Tentukan status berdasarkan notifikasi Midtrans
$status_midtrans = strtolower($data['transaction_status']);
$fraud_status = strtolower($data['fraud_status'] ?? '');

$status_database = 'Pending';

if ($status_midtrans === 'settlement') {
    $status_database = 'Berhasil';
} elseif ($status_midtrans === 'capture') {
    $status_database = ($fraud_status === 'accept')
        ? 'Berhasil'
        : 'Pending';
} elseif ($status_midtrans === 'pending') {
    $status_database = 'Pending';
} elseif (in_array($status_midtrans, ['deny', 'cancel', 'expire'])) {
    $status_database = 'Gagal';
} elseif ($status_midtrans === 'refund' || $status_midtrans === 'partial_refund') {
    $status_database = 'Refund';
}

// Simpan status terbaru ke database
$transaction_id = $data['transaction_id'] ?? '';

$update = mysqli_prepare(
    $koneksi,
    "UPDATE transaksi
     SET status_transaksi = ?, transaction_id = ?
     WHERE order_id = ?"
);

mysqli_stmt_bind_param(
    $update,
    "sss",
    $status_database,
    $transaction_id,
    $order_id
);

if (mysqli_stmt_execute($update)) {
    // Kirim detail akun game ke pembeli hanya bila statusnya Berhasil.
    // Pengaman duplikat ada di dalam helper (email_terkirim_at).
    if ($status_database === 'Berhasil') {
        kirim_detail_akun_untuk_order($koneksi, $order_id);
    } elseif ($status_database === 'Gagal') {
        kembalikan_stok_untuk_order($koneksi, $order_id);
    }

    perbarui_status_pemesanan(
        $koneksi,
        $order_id,
        status_pemesanan_untuk_transaksi($status_database)
    );

    http_response_code(200);
    echo 'OK';
} else {
    http_response_code(500);
    echo 'Database update failed';
}
?>