<?php
// Helper pengiriman email memakai PHPMailer + Gmail SMTP.
// Konfigurasi dibaca dari bin/mail_config.php.

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

if (!function_exists('buat_pengirim')) {
    function buat_pengirim(): PHPMailer
    {
        $config = require __DIR__ . '/mail_config.php';

        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = $config['host'];
        $mail->Port       = (int) $config['port'];
        $mail->SMTPSecure = strtolower((string) $config['encryption']) === 'ssl'
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->SMTPAuth   = true;
        $mail->Username   = $config['username'];
        $mail->Password   = $config['password'];
        $mail->CharSet    = PHPMailer::CHARSET_UTF8;

        $mail->setFrom($config['from_email'], $config['from_name']);

        return $mail;
    }
}

if (!function_exists('kirim_email')) {
    function kirim_email(string $tujuan, string $subjek, string $bodyHtml, string $bodyTeks = ''): bool
    {
        try {
            $mail = buat_pengirim();
            $mail->addAddress($tujuan);
            $mail->isHTML(true);
            $mail->Subject = $subjek;
            $mail->Body    = $bodyHtml;
            $mail->AltBody = $bodyTeks;

            return $mail->send();
        } catch (MailException $e) {
            error_log('Email gagal: ' . $e->getMessage());
            return false;
        } catch (Throwable $e) {
            error_log('Email gagal: ' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('kirim_detail_akun_untuk_order')) {
    // Mengirim email dan password akun game untuk satu order yang sudah Berhasil.
    // Membutuhkan kolom transaksi.jenis_game, transaksi.id_produk,
    // dan transaksi.email_terkirim_at (migrasi tahap berikutnya).
    function kirim_detail_akun_untuk_order(mysqli $koneksi, string $order_id): bool
    {
        // Ambil data transaksi
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT id_pembeli, email, produk_pembelian, tanggal_transaksi,
                    metode_pembayaran, total_harga, status_transaksi,
                    jenis_game, id_produk, email_terkirim_at
             FROM transaksi WHERE order_id = ? LIMIT 1"
        );
        if (!$stmt) {
            error_log('Email detail: gagal menyiapkan query transaksi.');
            return false;
        }

        mysqli_stmt_bind_param($stmt, 's', $order_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $trx = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($stmt);

        if (!$trx) {
            error_log('Email detail: transaksi tidak ditemukan untuk order ' . $order_id);
            return false;
        }

        // Anti duplikat: berhenti bila email sudah pernah terkirim
        if (!empty($trx['email_terkirim_at'])) {
            return false;
        }

        // Alamat tujuan: email snapshot transaksi, cadangan email profil akun
        $tujuan = trim((string) ($trx['email'] ?? ''));
        if ($tujuan === '') {
            $stmtAkun = mysqli_prepare(
                $koneksi,
                "SELECT email FROM akun WHERE id_akun = ? LIMIT 1"
            );
            if ($stmtAkun) {
                $idPembeli = (int) $trx['id_pembeli'];
                mysqli_stmt_bind_param($stmtAkun, 'i', $idPembeli);
                mysqli_stmt_execute($stmtAkun);
                $resAkun = mysqli_stmt_get_result($stmtAkun);
                $rowAkun = $resAkun ? mysqli_fetch_assoc($resAkun) : null;
                mysqli_stmt_close($stmtAkun);
                $tujuan = trim((string) ($rowAkun['email'] ?? ''));
            }
        }
        if ($tujuan === '') {
            error_log('Email detail: email tujuan kosong untuk order ' . $order_id);
            return false;
        }

        // Tentukan tabel stok dari snapshot jenis game
        $petaStok = [
            'ml'  => ['tabel' => 'ml',  'id' => 'id_ml'],
            'ff'  => ['tabel' => 'ff',  'id' => 'id_ff'],
            'pes' => ['tabel' => 'pes', 'id' => 'id_pes'],
        ];
        $jenis = strtolower(trim((string) ($trx['jenis_game'] ?? '')));
        $idProduk = (int) ($trx['id_produk'] ?? 0);
        if (!isset($petaStok[$jenis]) || $idProduk <= 0) {
            error_log('Email detail: snapshot game/produk tidak lengkap untuk order ' . $order_id);
            return false;
        }

        $info = $petaStok[$jenis];
        $stmtStok = mysqli_prepare(
            $koneksi,
            "SELECT email, password FROM {$info['tabel']} WHERE {$info['id']} = ? LIMIT 1"
        );
        if (!$stmtStok) {
            error_log('Email detail: gagal menyiapkan query stok untuk order ' . $order_id);
            return false;
        }
        mysqli_stmt_bind_param($stmtStok, 'i', $idProduk);
        mysqli_stmt_execute($stmtStok);
        $resStok = mysqli_stmt_get_result($stmtStok);
        $stok = $resStok ? mysqli_fetch_assoc($resStok) : null;
        mysqli_stmt_close($stmtStok);

        if (!$stok) {
            error_log('Email detail: stok tidak ditemukan untuk order ' . $order_id);
            return false;
        }

        // Pembayaran ini sudah Berhasil: tandai stoknya terjual.
        mysqli_query($koneksi, "UPDATE {$info['tabel']} SET status = 'terjual' WHERE {$info['id']} = $idProduk");

        // Klaim pengiriman agar tidak dobel bila webhook dan halaman hasil sama-sama memicu
        $stmtKlaim = mysqli_prepare(
            $koneksi,
            "UPDATE transaksi SET email_terkirim_at = NOW()
             WHERE order_id = ? AND email_terkirim_at IS NULL"
        );
        if (!$stmtKlaim) {
            return false;
        }
        mysqli_stmt_bind_param($stmtKlaim, 's', $order_id);
        mysqli_stmt_execute($stmtKlaim);
        $terklaim = mysqli_stmt_affected_rows($stmtKlaim) === 1;
        mysqli_stmt_close($stmtKlaim);
        if (!$terklaim) {
            return false;
        }

        $e = static function ($v): string {
            return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        };

        $tanggal = date('d-m-Y H:i', strtotime((string) $trx['tanggal_transaksi']));
        $total = 'Rp ' . number_format((float) $trx['total_harga'], 0, ',', '.');

        $bodyHtml =
            '<div style="font-family: Arial, sans-serif; color: #0f1f3d;">' .
            '<h2 style="margin-bottom: 8px;">Detail Akun Game Pembelian Berhasil</h2>' .
            '<p>Terima kasih, pembayaran Anda terverifikasi. Berikut detail pembelian dan data login akun game Anda.</p>' .
            '<p>Order ID: <strong>' . $e($order_id) . '</strong><br>' .
            'Produk: <strong>' . $e($trx['produk_pembelian']) . '</strong><br>' .
            'Tanggal: ' . $e($tanggal) . '<br>' .
            'Metode Pembayaran: ' . $e($trx['metode_pembayaran']) . '<br>' .
            'Total: <strong>' . $e($total) . '</strong></p>' .
            '<div style="background: #f1f5f9; border: 1px solid #dce5f2; border-radius: 10px; padding: 16px; margin: 16px 0;">' .
            '<p style="margin: 0 0 8px;"><strong>Email akun game:</strong> ' . $e($stok['email']) . '</p>' .
            '<p style="margin: 0;"><strong>Password akun game:</strong> ' . $e($stok['password']) . '</p>' .
            '</div>' .
            '<p style="color: #b91c1c;">Penting: jaga data login ini tetap rahasia dan jangan bagikan kepada siapa pun.</p>' .
            '<p>Anda juga dapat melihat status pembayaran pada halaman hasil pembayaran di situs AMP STORE.</p>' .
            '</div>';

        $bodyTeks =
            "Detail Akun Game Pembelian Berhasil\n\n" .
            "Order ID: {$order_id}\n" .
            "Produk: {$trx['produk_pembelian']}\n" .
            "Tanggal: {$tanggal}\n" .
            "Metode Pembayaran: {$trx['metode_pembayaran']}\n" .
            "Total: {$total}\n\n" .
            "Email akun game: {$stok['email']}\n" .
            "Password akun game: {$stok['password']}\n\n" .
            "Penting: jaga data login ini tetap rahasia dan jangan bagikan kepada siapa pun.\n";

        $terkirim = kirim_email(
            $tujuan,
            'Detail Akun Game Pembelian Berhasil - AMP STORE',
            $bodyHtml,
            $bodyTeks
        );

        if (!$terkirim) {
            // Kembalikan klaim supaya dapat dicoba lagi saat halaman hasil dibuka berikutnya
            $stmtBatal = mysqli_prepare(
                $koneksi,
                "UPDATE transaksi SET email_terkirim_at = NULL WHERE order_id = ?"
            );
            if ($stmtBatal) {
                mysqli_stmt_bind_param($stmtBatal, 's', $order_id);
                mysqli_stmt_execute($stmtBatal);
                mysqli_stmt_close($stmtBatal);
            }
            return false;
        }

        return true;
    }
}

if (!function_exists('kembalikan_stok_untuk_order')) {
    // Mengembalikan stok berstatus pending menjadi tersedia (pembayaran gagal/kedaluwarsa).
    function kembalikan_stok_untuk_order(mysqli $koneksi, string $order_id): bool
    {
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT jenis_game, id_produk FROM transaksi WHERE order_id = ? LIMIT 1"
        );
        if (!$stmt) {
            return false;
        }

        mysqli_stmt_bind_param($stmt, 's', $order_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $trx = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($stmt);

        $petaStok = [
            'ml'  => ['tabel' => 'ml',  'id' => 'id_ml'],
            'ff'  => ['tabel' => 'ff',  'id' => 'id_ff'],
            'pes' => ['tabel' => 'pes', 'id' => 'id_pes'],
        ];
        $jenis = strtolower(trim((string) ($trx['jenis_game'] ?? '')));
        $idProduk = (int) ($trx['id_produk'] ?? 0);
        if (!isset($petaStok[$jenis]) || $idProduk <= 0) {
            return false;
        }

        $info = $petaStok[$jenis];
        $stmtUpdate = mysqli_prepare(
            $koneksi,
            "UPDATE {$info['tabel']} SET status = 'tersedia' WHERE {$info['id']} = ? AND status = 'pending'"
        );
        if (!$stmtUpdate) {
            return false;
        }
        mysqli_stmt_bind_param($stmtUpdate, 'i', $idProduk);
        $berhasil = mysqli_stmt_execute($stmtUpdate);
        mysqli_stmt_close($stmtUpdate);

        return (bool) $berhasil;
    }
}

if (!function_exists('kirim_email_otp')) {
    function kirim_email_otp(string $tujuan, string $kode): bool
    {
        $bodyHtml =
            '<div style="font-family: Arial, sans-serif; color: #0f1f3d;">' .
            '<h2 style="margin-bottom: 8px;">Kode Verifikasi Reset Password</h2>' .
            '<p>Kode verifikasi Anda adalah:</p>' .
            '<p style="font-size: 28px; font-weight: bold; letter-spacing: 6px; margin: 16px 0;">' . htmlspecialchars($kode, ENT_QUOTES, 'UTF-8') . '</p>' .
            '<p>Kode ini berlaku selama 10 menit. Jangan bagikan kode ini kepada siapa pun.</p>' .
            '<p>Jika Anda tidak meminta reset password, abaikan email ini.</p>' .
            '</div>';

        $bodyTeks =
            "Kode Verifikasi Reset Password\n\n" .
            "Kode Anda: {$kode}\n\n" .
            "Kode ini berlaku selama 10 menit. Jangan bagikan kode ini kepada siapa pun.\n" .
            "Jika Anda tidak meminta reset password, abaikan email ini.\n";

        return kirim_email(
            $tujuan,
            'Kode Verifikasi Reset Password - AMP STORE',
            $bodyHtml,
            $bodyTeks
        );
    }
}

if (!function_exists('kirim_email_reset_berhasil')) {
    function kirim_email_reset_berhasil(string $tujuan): bool
    {
        $bodyHtml =
            '<div style="font-family: Arial, sans-serif; color: #0f1f3d;">' .
            '<h2 style="margin-bottom: 8px;">Password Berhasil Diubah</h2>' .
            '<p>Password akun AMP STORE Anda berhasil diubah.</p>' .
            '<p>Jika Anda tidak melakukan perubahan ini, segera hubungi admin.</p>' .
            '</div>';

        $bodyTeks =
            "Password Berhasil Diubah\n\n" .
            "Password akun AMP STORE Anda berhasil diubah.\n" .
            "Jika Anda tidak melakukan perubahan ini, segera hubungi admin.\n";

        return kirim_email(
            $tujuan,
            'Password Berhasil Diubah - AMP STORE',
            $bodyHtml,
            $bodyTeks
        );
    }
}
