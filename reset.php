<?php
session_start();

require_once __DIR__ . '/bin/database.php';
require_once __DIR__ . '/bin/auth.php';
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/bin/email.php';

$pesan_sukses = '';
$pesan_error = '';
$langkah = 'minta';
$email_form = '';
$email_akun_login = '';

function sensor_email(string $email): string
{
    $email = strtolower(trim($email));
    $pos = strpos($email, '@');
    if ($pos === false) {
        return '***';
    }

    $nama = substr($email, 0, $pos);
    $domain = substr($email, $pos);
    if (strlen($nama) <= 3) {
        return str_repeat('*', max(1, strlen($nama))) . $domain;
    }

    return substr($nama, 0, 2)
        . str_repeat('*', strlen($nama) - 3)
        . substr($nama, -1)
        . $domain;
}

// Pengguna yang sedang login tetapi belum mempunyai email wajib menautkannya dulu
$wajib_tautkan_gmail = false;
if (is_logged_in()) {
    $stmtAkun = mysqli_prepare($koneksi, "SELECT email FROM akun WHERE id_akun = ? LIMIT 1");
    if ($stmtAkun) {
        $idLogin = (int) ($_SESSION['id_akun'] ?? 0);
        mysqli_stmt_bind_param($stmtAkun, 'i', $idLogin);
        mysqli_stmt_execute($stmtAkun);
        $resAkun = mysqli_stmt_get_result($stmtAkun);
        $rowAkun = $resAkun ? mysqli_fetch_assoc($resAkun) : null;
        mysqli_stmt_close($stmtAkun);

        if (!$rowAkun || trim((string) ($rowAkun['email'] ?? '')) === '') {
            $wajib_tautkan_gmail = true;
        } else {
            $email_akun_login = trim((string) $rowAkun['email']);
            $email_form = $email_akun_login;
        }
    }
}

// Tanda verifikasi setelah OTP benar (berlaku 10 menit)
$reset_user_id = isset($_SESSION['reset_user_id']) ? (int) $_SESSION['reset_user_id'] : 0;
$reset_verified_at = isset($_SESSION['reset_verified_at']) ? (int) $_SESSION['reset_verified_at'] : 0;
$verifikasi_valid = $reset_user_id > 0
    && $reset_verified_at > 0
    && (time() - $reset_verified_at) <= 600;

if ($verifikasi_valid) {
    $langkah = 'password';
}

if (!$wajib_tautkan_gmail) {
    // Tahap 1: minta kode OTP
    if (isset($_POST['kirim_otp'])) {
        $email_form = $email_akun_login !== ''
            ? $email_akun_login
            : strtolower(trim($_POST['email'] ?? ''));

        $terakhir_kirim = isset($_SESSION['otp_terakhir_dikirim'])
            ? (int) $_SESSION['otp_terakhir_dikirim'] : 0;
        $sisa_cooldown = $terakhir_kirim > 0 ? 60 - (time() - $terakhir_kirim) : 0;

        if ($sisa_cooldown > 0) {
            $pesan_error = 'Tunggu ' . $sisa_cooldown . ' detik lagi sebelum meminta kode baru.';
            $langkah = 'otp';
        } elseif (!filter_var($email_form, FILTER_VALIDATE_EMAIL)) {
            $pesan_error = 'Format email tidak valid.';
            $langkah = 'minta';
        } else {
            $stmtCari = mysqli_prepare(
                $koneksi,
                "SELECT id_akun FROM akun WHERE email = ? LIMIT 1"
            );
            mysqli_stmt_bind_param($stmtCari, 's', $email_form);
            mysqli_stmt_execute($stmtCari);
            $resCari = mysqli_stmt_get_result($stmtCari);
            $akun = $resCari ? mysqli_fetch_assoc($resCari) : null;
            mysqli_stmt_close($stmtCari);

            if ($akun) {
                $kode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $hashKode = hash('sha256', $kode);
                $kedaluwarsa = date('Y-m-d H:i:s', time() + 600);

                $stmtOtp = mysqli_prepare(
                    $koneksi,
                    "INSERT INTO otp_reset (id_akun, otp_hash, otp_expires_at, percobaan)
                     VALUES (?, ?, ?, 0)
                     ON DUPLICATE KEY UPDATE
                         otp_hash = VALUES(otp_hash),
                         otp_expires_at = VALUES(otp_expires_at),
                         percobaan = 0,
                         dibuat_at = NOW()"
                );
                $idAkunOtp = (int) $akun['id_akun'];
                mysqli_stmt_bind_param($stmtOtp, 'iss', $idAkunOtp, $hashKode, $kedaluwarsa);
                $tersimpan = mysqli_stmt_execute($stmtOtp);
                mysqli_stmt_close($stmtOtp);

                if (!$tersimpan || !kirim_email_otp($email_form, $kode)) {
                    $pesan_error = 'Gagal mengirim kode OTP. Silakan coba lagi.';
                    $langkah = 'minta';
                } else {
                    $_SESSION['otp_terakhir_dikirim'] = time();
                    $pesan_sukses = 'Jika email terdaftar, kode OTP telah dikirim. Kode berlaku selama 10 menit.';
                    $langkah = 'otp';
                }
            } else {
                // Pesan dibuat sama agar tidak membocorkan akun mana yang terdaftar
                $_SESSION['otp_terakhir_dikirim'] = time();
                $pesan_sukses = 'Jika email terdaftar, kode OTP telah dikirim. Kode berlaku selama 10 menit.';
                $langkah = 'otp';
            }
        }
    }

    // Tahap 2: verifikasi kode OTP
    if (isset($_POST['verifikasi_otp'])) {
        $email_form = $email_akun_login !== ''
            ? $email_akun_login
            : strtolower(trim($_POST['email'] ?? ''));
        $kode_input = trim((string) ($_POST['otp'] ?? ''));
        $langkah = 'otp';

        $stmtVerif = mysqli_prepare(
            $koneksi,
            "SELECT a.id_akun, o.otp_hash, o.otp_expires_at, o.percobaan
             FROM otp_reset o
             JOIN akun a ON a.id_akun = o.id_akun
             WHERE a.email = ? LIMIT 1"
        );
        mysqli_stmt_bind_param($stmtVerif, 's', $email_form);
        mysqli_stmt_execute($stmtVerif);
        $resVerif = mysqli_stmt_get_result($stmtVerif);
        $dataOtp = $resVerif ? mysqli_fetch_assoc($resVerif) : null;
        mysqli_stmt_close($stmtVerif);

        if (!$dataOtp || empty($dataOtp['otp_hash'])) {
            $pesan_error = 'Kode OTP tidak valid. Silakan minta kode baru.';
            $langkah = 'minta';
        } elseif (strtotime((string) $dataOtp['otp_expires_at']) <= time()) {
            $stmtHapus = mysqli_prepare($koneksi, "DELETE FROM otp_reset WHERE id_akun = ?");
            mysqli_stmt_bind_param($stmtHapus, 'i', $dataOtp['id_akun']);
            mysqli_stmt_execute($stmtHapus);
            mysqli_stmt_close($stmtHapus);

            $pesan_error = 'Kode OTP sudah kedaluwarsa. Silakan minta kode baru.';
            $langkah = 'minta';
        } elseif (!hash_equals((string) $dataOtp['otp_hash'], hash('sha256', $kode_input))) {
            $percobaanBaru = (int) $dataOtp['percobaan'] + 1;

            if ($percobaanBaru >= 5) {
                $stmtHapus = mysqli_prepare($koneksi, "DELETE FROM otp_reset WHERE id_akun = ?");
                mysqli_stmt_bind_param($stmtHapus, 'i', $dataOtp['id_akun']);
                mysqli_stmt_execute($stmtHapus);
                mysqli_stmt_close($stmtHapus);

                $pesan_error = 'Kode OTP salah sebanyak 5 kali dan sudah tidak berlaku. Silakan minta kode baru.';
                $langkah = 'minta';
            } else {
                $stmtCoba = mysqli_prepare($koneksi, "UPDATE otp_reset SET percobaan = ? WHERE id_akun = ?");
                mysqli_stmt_bind_param($stmtCoba, 'ii', $percobaanBaru, $dataOtp['id_akun']);
                mysqli_stmt_execute($stmtCoba);
                mysqli_stmt_close($stmtCoba);

                $pesan_error = 'Kode OTP salah. Percobaan ke-' . $percobaanBaru . ' dari 5.';
            }
        } else {
            $stmtHapus = mysqli_prepare($koneksi, "DELETE FROM otp_reset WHERE id_akun = ?");
            mysqli_stmt_bind_param($stmtHapus, 'i', $dataOtp['id_akun']);
            mysqli_stmt_execute($stmtHapus);
            mysqli_stmt_close($stmtHapus);

            $_SESSION['reset_user_id'] = (int) $dataOtp['id_akun'];
            $_SESSION['reset_verified_at'] = time();

            header('Location: ' . BASE_URL . '/reset.php?langkah=password');
            exit;
        }
    }

    // Tahap 3: simpan password baru
    if (isset($_POST['simpan_password_baru'])) {
        $password_baru = $_POST['password_baru'] ?? '';
        $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

        if (!$verifikasi_valid) {
            unset($_SESSION['reset_user_id'], $_SESSION['reset_verified_at']);
            $pesan_error = 'Sesi verifikasi OTP sudah berakhir. Silakan minta kode baru.';
            $langkah = 'minta';
        } elseif (strlen($password_baru) < 8) {
            $pesan_error = 'Password baru minimal 8 karakter.';
            $langkah = 'password';
        } elseif ($password_baru !== $konfirmasi_password) {
            $pesan_error = 'Konfirmasi password tidak sama.';
            $langkah = 'password';
        } else {
            $stmtEmail = mysqli_prepare($koneksi, "SELECT email FROM akun WHERE id_akun = ? LIMIT 1");
            $emailTujuan = '';
            if ($stmtEmail) {
                mysqli_stmt_bind_param($stmtEmail, 'i', $reset_user_id);
                mysqli_stmt_execute($stmtEmail);
                $resEmail = mysqli_stmt_get_result($stmtEmail);
                $rowEmail = $resEmail ? mysqli_fetch_assoc($resEmail) : null;
                mysqli_stmt_close($stmtEmail);
                $emailTujuan = trim((string) ($rowEmail['email'] ?? ''));
            }

            $stmtUpdate = mysqli_prepare(
                $koneksi,
                "UPDATE akun SET password = ? WHERE id_akun = ?"
            );
            mysqli_stmt_bind_param(
                $stmtUpdate,
                'si',
                password_hash($password_baru, PASSWORD_DEFAULT),
                $reset_user_id
            );
            $berhasilUpdate = mysqli_stmt_execute($stmtUpdate);
            mysqli_stmt_close($stmtUpdate);

            if ($berhasilUpdate) {
                unset($_SESSION['reset_user_id'], $_SESSION['reset_verified_at']);

                if ($emailTujuan !== '') {
                    kirim_email_reset_berhasil($emailTujuan);
                }

                if (is_logged_in()) {
                    header('Location: ' . get_home_url());
                } else {
                    $_SESSION['login_pesan'] = 'Password berhasil diubah. Silakan login dengan password baru.';
                    header('Location: ' . BASE_URL . '/login.php');
                }
                exit;
            }

            $pesan_error = 'Gagal menyimpan password baru. Silakan coba lagi.';
            $langkah = 'password';
        }
    }

    if (isset($_GET['langkah']) && $_GET['langkah'] === 'password' && !$verifikasi_valid) {
        $pesan_error = 'Sesi verifikasi OTP sudah berakhir. Silakan minta kode baru.';
        $langkah = 'minta';
    }
}

// Sisa jeda meminta kode baru (60 detik sejak pengiriman terakhir)
$sisaCooldownOtp = 0;
if (isset($_SESSION['otp_terakhir_dikirim'])) {
    $sisaCooldownOtp = max(0, 60 - (time() - (int) $_SESSION['otp_terakhir_dikirim']));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - AMP STORE</title>
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/bin/logo/logo.png">
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/css/user.css?v=20261213" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/tailwind.css?v=20261213" rel="stylesheet">
    <style>
        /* Teks kartu auth selalu terang (anti cache CSS lama) */
        .auth-card h2 {
            color: #ffffff;
            font-weight: 800;
            text-shadow: 0 0 12px rgba(0, 192, 255, 0.65), 0 1px 2px rgba(0, 0, 0, 0.6);
        }

        .auth-card .auth-subtitle {
            color: rgba(255, 255, 255, 0.75);
        }

        .auth-card .form-label {
            color: #ffffff;
            font-weight: 700;
            text-shadow: 0 0 8px rgba(0, 192, 255, 0.55), 0 1px 2px rgba(0, 0, 0, 0.6);
        }

        .auth-link {
            color: rgba(255, 255, 255, 0.7);
        }

        .auth-link a {
            color: #00c0ff;
        }

        .back-home {
            color: rgba(255, 255, 255, 0.65);
        }
    </style>
</head>
<body class="auth-page">

    <div class="auth-card">

        <img
            src="<?= BASE_URL ?>/bin/logo/logo.png"
            alt="AMP STORE"
            class="auth-logo"
        >

        <h2>Reset Password</h2>

        <?php if ($wajib_tautkan_gmail): ?>
            <div class="alert alert-warning py-2 rounded-3 text-center small">
                <strong>Wajib tautkan Gmail terlebih dahulu.</strong><br>
                Alamat email pada akun Anda masih kosong. Isi alamat Gmail pada Pengaturan Akun, simpan perubahan, lalu coba reset password lagi.
            </div>
            <a href="<?= BASE_URL ?>/pelanggan/updateuser.php" class="btn-auth d-block text-center text-decoration-none mb-3">
                Isi Email di Pengaturan Akun
            </a>
        <?php else: ?>
            <p class="auth-subtitle">
                <?php if ($langkah === 'otp'): ?>
                    Masukkan kode OTP yang dikirim ke email Anda
                <?php elseif ($langkah === 'password'): ?>
                    Buat password baru untuk akun Anda
                <?php else: ?>
                    Masukkan email akun Anda untuk menerima kode OTP
                <?php endif; ?>
            </p>

            <?php if ($pesan_sukses !== ''): ?>
                <div class="alert alert-success py-2 rounded-3 text-center small">
                    <?= htmlspecialchars($pesan_sukses, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <?php if ($pesan_error !== ''): ?>
                <div class="alert alert-danger py-2 rounded-3 text-center small">
                    <?= htmlspecialchars($pesan_error, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <?php if ($langkah === 'minta'): ?>
                <form method="POST" action="<?= BASE_URL ?>/reset.php">
                    <?php if ($email_akun_login !== ''): ?>
                        <p class="text-center mb-3">
                            Kode OTP akan dikirim ke email akun Anda:<br>
                            <strong><?= htmlspecialchars(sensor_email($email_akun_login), ENT_QUOTES, 'UTF-8'); ?></strong>
                        </p>
                    <?php else: ?>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" placeholder="Masukkan email akun" autocomplete="email" value="<?= htmlspecialchars($email_form, ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    <?php endif; ?>
                    <button type="submit" name="kirim_otp" class="btn-auth">Kirim Kode OTP</button>
                </form>
            <?php elseif ($langkah === 'otp'): ?>
                <form method="POST" action="<?= BASE_URL ?>/reset.php">
                    <input type="hidden" name="email" value="<?= htmlspecialchars($email_form, ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="mb-3">
                        <label class="form-label">Kode OTP</label>
                        <input type="text" name="otp" class="form-control text-center" placeholder="6 digit kode" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
                        <div class="form-text">Kode berlaku selama 10 menit dan maksimal 5 kali percobaan.</div>
                    </div>
                    <button type="submit" name="verifikasi_otp" class="btn-auth">Verifikasi Kode</button>
                </form>
                <div class="auth-link">
                    <?php if ($sisaCooldownOtp > 0): ?>
                        <div id="teksHitungMundur" class="text-muted small mb-1">
                            Tunggu <span id="sisaKode"><?= sprintf('%02d:%02d', intdiv($sisaCooldownOtp, 60), $sisaCooldownOtp % 60); ?></span> untuk meminta kode baru
                        </div>
                    <?php endif; ?>
                    <a
                        id="tautanMintaBaru"
                        href="<?= BASE_URL ?>/reset.php"
                        <?= $sisaCooldownOtp > 0 ? 'class="disabled text-muted" aria-disabled="true" style="opacity:.55; pointer-events:none;"' : ''; ?>
                    >Minta kode baru</a>
                </div>
            <?php elseif ($langkah === 'password'): ?>
                <form method="POST" action="<?= BASE_URL ?>/reset.php">
                    <div class="mb-3">
                        <label class="form-label">Password Baru</label>
                        <input type="password" name="password_baru" class="form-control" placeholder="Minimal 8 karakter" minlength="8" autocomplete="new-password" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Konfirmasi Password Baru</label>
                        <input type="password" name="konfirmasi_password" class="form-control" placeholder="Ulangi password baru" minlength="8" autocomplete="new-password" required>
                    </div>
                    <button type="submit" name="simpan_password_baru" class="btn-auth">Simpan Password Baru</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>

        <a href="<?= BASE_URL ?>/login.php" class="back-home">
            &larr; Kembali ke Login
        </a>

    </div>

<?php if ($langkah === 'otp' && $sisaCooldownOtp > 0): ?>
<script>
let sisa = <?= (int) $sisaCooldownOtp ?>;
const timer = setInterval(function () {
    sisa--;
    if (sisa <= 0) {
        clearInterval(timer);
        const teks = document.getElementById('teksHitungMundur');
        if (teks) {
            teks.remove();
        }
        const tautan = document.getElementById('tautanMintaBaru');
        if (tautan) {
            tautan.classList.remove('disabled', 'text-muted');
            tautan.removeAttribute('aria-disabled');
            tautan.style.opacity = '';
            tautan.style.pointerEvents = '';
        }
    } else {
        const span = document.getElementById('sisaKode');
        if (span) {
            span.textContent =
                String(Math.floor(sisa / 60)).padStart(2, '0') + ':' +
                String(sisa % 60).padStart(2, '0');
        }
    }
}, 1000);
</script>
<?php endif; ?>
</body>
</html>
