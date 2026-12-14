<?php
// Helper tabel pemesanan: satu baris per transaksi untuk halaman admin.

if (!function_exists('status_pemesanan_untuk_transaksi')) {
    function status_pemesanan_untuk_transaksi(string $status_transaksi): string
    {
        $status = strtolower(trim($status_transaksi));

        if ($status === 'berhasil') {
            return 'Selesai';
        }
        if ($status === 'pending') {
            return 'Diproses';
        }

        return 'Dibatalkan';
    }
}

if (!function_exists('buat_pemesanan')) {
    function buat_pemesanan(
        mysqli $koneksi,
        int $id_transaksi,
        string $order_id,
        int $id_pembeli,
        ?string $email_pembeli,
        ?string $jenis_game,
        ?int $id_produk,
        string $produk_pembelian,
        float $total_harga,
        ?string $kedaluwarsa_at
    ): bool {
        $stmt = mysqli_prepare(
            $koneksi,
            "INSERT INTO pemesanan
                (id_transaksi, order_id, id_pembeli, email_pembeli,
                 jenis_game, id_produk, produk_pembelian, total_harga,
                 status_pemesanan, kedaluwarsa_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Diproses', ?)
             ON DUPLICATE KEY UPDATE
                 email_pembeli = VALUES(email_pembeli),
                 jenis_game = VALUES(jenis_game),
                 id_produk = VALUES(id_produk),
                 kedaluwarsa_at = VALUES(kedaluwarsa_at)"
        );
        if (!$stmt) {
            error_log('Pemesanan: gagal menyiapkan query buat pemesanan untuk order ' . $order_id);
            return false;
        }

        mysqli_stmt_bind_param(
            $stmt,
            'isissisds',
            $id_transaksi,
            $order_id,
            $id_pembeli,
            $email_pembeli,
            $jenis_game,
            $id_produk,
            $produk_pembelian,
            $total_harga,
            $kedaluwarsa_at
        );

        $berhasil = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        return (bool) $berhasil;
    }
}

if (!function_exists('perbarui_status_pemesanan')) {
    function perbarui_status_pemesanan(mysqli $koneksi, string $order_id, string $status_pemesanan): bool
    {
        $stmt = mysqli_prepare(
            $koneksi,
            "UPDATE pemesanan SET status_pemesanan = ? WHERE order_id = ?"
        );
        if (!$stmt) {
            error_log('Pemesanan: gagal menyiapkan query status untuk order ' . $order_id);
            return false;
        }

        mysqli_stmt_bind_param($stmt, 'ss', $status_pemesanan, $order_id);
        $berhasil = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        return (bool) $berhasil;
    }
}
