<?php
session_start();
require_once dirname(__DIR__, 2) . "/bin/database.php";
require_once dirname(__DIR__, 2) . "/bin/auth.php";
require_admin();

$username = $_SESSION['username'] ?? null;
$home_url = get_home_url();
$folder_upload = ROOT_PATH . "/bin/img_stok/efootball/";

if (!is_dir($folder_upload)) {
    mkdir($folder_upload, 0777, true);
}

// Logout
if (isset($_POST["logout"])) {
    session_unset();
    session_destroy();
    header("Location: " . BASE_URL . "/index.php");
    exit;
}

// Kembali ke dashboard
if (isset($_POST['home'])) {
    header("Location: " . $home_url);
    exit;
}

// Proses tambah dan edit stok
if (isset($_POST["tambah_stok"]) || isset($_POST["update_stok"])) {
    $is_edit = isset($_POST["update_stok"]);

    $judul = mysqli_real_escape_string($koneksi, trim($_POST['judul']));
    $harga = (int) $_POST['harga'];
    $email = mysqli_real_escape_string($koneksi, trim($_POST['email']));
    $password = mysqli_real_escape_string($koneksi, $_POST['password']);
    $jumlah_epic = max(0, (int) $_POST['jumlah_epic']);
    $jumlah_showtime = max(0, (int) $_POST['jumlah_showtime']);
    $deskripsi = mysqli_real_escape_string($koneksi, trim($_POST['deskripsi']));

    // Edit stok
    if ($is_edit) {
        $id_edit = (int) $_POST['id_pes'];

        $query = "UPDATE pes SET
                    judul = '$judul',
                    harga = '$harga',
                    email = '$email',
                    password = '$password',
                    jumlah_epic = '$jumlah_epic',
                    jumlah_showtime = '$jumlah_showtime',
                    deskripsi = '$deskripsi'
                  WHERE id_pes = $id_edit";

        if (mysqli_query($koneksi, $query)) {
            echo "<script>alert('Data akun berhasil diperbarui!'); window.location='../stok/efootball.php';</script>";
        } else {
            echo "<script>alert('Gagal memperbarui data: " . addslashes(mysqli_error($koneksi)) . "'); window.location='../stok/efootball.php';</script>";
        }
        exit;
    }

    // Upload gambar untuk stok baru
    $allowed_ext = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $uploaded_files = [];
    $uploaded_paths = [];

    if (!empty($_FILES['gambar']['name'][0])) {
        $total_files = count($_FILES['gambar']['name']);

        for ($i = 0; $i < $total_files; $i++) {
            if ($_FILES['gambar']['error'][$i] !== UPLOAD_ERR_OK) {
                continue;
            }

            $nama_asli = basename($_FILES['gambar']['name'][$i]);
            $tmp_file = $_FILES['gambar']['tmp_name'][$i];
            $ekstensi = strtolower(pathinfo($nama_asli, PATHINFO_EXTENSION));

            if (!in_array($ekstensi, $allowed_ext, true)) {
                foreach ($uploaded_paths as $path) {
                    if (file_exists($path)) {
                        unlink($path);
                    }
                }

                echo "<script>alert('File harus berupa JPG, JPEG, PNG, WEBP, atau GIF!'); window.location='efootball.php';</script>";
                exit;
            }

            $nama_file = time() . "_" . $i . "_" . preg_replace("/[^a-zA-Z0-9._-]/", "_", $nama_asli);
            $path_tujuan = $folder_upload . $nama_file;

            if (move_uploaded_file($tmp_file, $path_tujuan)) {
                $uploaded_files[] = $nama_file;
                $uploaded_paths[] = $path_tujuan;
            }
        }
    }

    if (!empty($uploaded_files)) {
        $foto_json = mysqli_real_escape_string($koneksi, json_encode($uploaded_files));

        $query = "INSERT INTO pes
                  (judul, harga, deskripsi, foto, email, password, jumlah_epic, jumlah_showtime)
                  VALUES
                  ('$judul', '$harga', '$deskripsi', '$foto_json', '$email', '$password', '$jumlah_epic', '$jumlah_showtime')";

        if (mysqli_query($koneksi, $query)) {
            echo "<script>alert('Stok akun berhasil ditambahkan!'); window.location='efootball.php';</script>";
        } else {
            foreach ($uploaded_paths as $path) {
                if (file_exists($path)) {
                    unlink($path);
                }
            }

            echo "<script>alert('Gagal menyimpan data: " . addslashes(mysqli_error($koneksi)) . "'); window.location='efootball.php';</script>";
        }
        exit;
    }

    echo "<script>alert('Silakan pilih minimal satu gambar!'); window.location='efootball.php';</script>";
    exit;
}

// Ambil data untuk diedit
$data_edit = null;

if (isset($_GET['edit'])) {
    $id_edit = (int) $_GET['edit'];
    $query_edit = mysqli_query($koneksi, "SELECT * FROM pes WHERE id_pes = $id_edit LIMIT 1");

    if ($query_edit && mysqli_num_rows($query_edit) > 0) {
        $data_edit = mysqli_fetch_assoc($query_edit);
    }
}

// Proses hapus stok dan gambar
if (isset($_GET['hapus'])) {
    $id_hapus = (int) $_GET['hapus'];

    if ($id_hapus > 0) {
        $cek = mysqli_query($koneksi, "SELECT foto FROM pes WHERE id_pes = $id_hapus LIMIT 1");

        if ($cek && mysqli_num_rows($cek) > 0) {
            $row_gambar = mysqli_fetch_assoc($cek);
            $raw_gambar = $row_gambar['foto'] ?? '';

            $daftar_file = json_decode($raw_gambar, true);

            if (!is_array($daftar_file)) {
                $daftar_file = !empty($raw_gambar) ? [$raw_gambar] : [];
            }

            foreach ($daftar_file as $nama_file) {
                $file_lama = $folder_upload . basename((string) $nama_file);

                if (!empty($nama_file) && file_exists($file_lama)) {
                    unlink($file_lama);
                }
            }
        }

        if (mysqli_query($koneksi, "DELETE FROM pes WHERE id_pes = $id_hapus")) {
            echo "<script>alert('Stok berhasil dihapus!'); window.location='efootball.php';</script>";
        } else {
            echo "<script>alert('Gagal menghapus stok: " . addslashes(mysqli_error($koneksi)) . "'); window.location='efootball.php';</script>";
        }
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/bin/logo/logo.png">
    <title>AMP STORE - Admin eFootball</title>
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
                        <li><a class="dropdown-item active" aria-current="true" href="<?= BASE_URL ?>/admin/tambah/efootball.php">eFootball</a></li>
                    </ul>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Pemesanan</a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/pemesanan/mlbb.php">Mobile Legends</a></li>
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/pemesanan/freefire.php">Free Fire</a></li>
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/pemesanan/efootball.php">eFootball</a></li>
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

<!-- KONTEN TAMBAH & DAFTAR STOK -->
<div class="container my-5">
    <div class="row g-4">

        <!-- FORM TAMBAH / EDIT STOK -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-header bg-dark text-white fw-bold py-3 rounded-top-4">
                    <?= $data_edit ? 'Edit Stok Akun eFootball' : '+ Tambah Stok Akun eFootball'; ?>
                </div>

                <div class="card-body p-4">
                    <form action="" method="POST" enctype="multipart/form-data">

                        <?php if ($data_edit): ?>
                            <input type="hidden" name="id_pes" value="<?= (int) $data_edit['id_pes']; ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Judul Akun</label>
                            <input type="text" name="judul" class="form-control"
                                   value="<?= htmlspecialchars($data_edit['judul'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                   placeholder="Contoh: Akun eFootball Full Epic" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Harga (Rp)</label>
                            <input type="number" name="harga" class="form-control" min="0"
                                   value="<?= htmlspecialchars($data_edit['harga'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                   placeholder="Contoh: 200000" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email Akun</label>
                            <input type="email" name="email" class="form-control"
                                   value="<?= htmlspecialchars($data_edit['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                   placeholder="Contoh: akunefootball@gmail.com" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Password Akun</label>
                            <input type="text" name="password" class="form-control"
                                   value="<?= htmlspecialchars($data_edit['password'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                   placeholder="Masukkan password akun" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Jumlah Kartu Epic</label>
                            <input type="number" name="jumlah_epic" class="form-control" min="0"
                                   value="<?= (int) ($data_edit['jumlah_epic'] ?? 0); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Jumlah Kartu Showtime</label>
                            <input type="number" name="jumlah_showtime" class="form-control" min="0"
                                   value="<?= (int) ($data_edit['jumlah_showtime'] ?? 0); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Gambar Akun (Bisa pilih lebih dari 1)</label>

                            <?php if ($data_edit): ?>
                                <small class="text-muted d-block mb-2">
                                    Gambar lama tetap digunakan saat mengedit data.
                                </small>
                            <?php else: ?>
                                <input type="file" name="gambar[]" class="form-control"
                                       accept="image/*" multiple required>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Deskripsi</label>
                            <textarea name="deskripsi" class="form-control" rows="3"
                                      placeholder="Detail akun..." required><?= htmlspecialchars($data_edit['deskripsi'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                        </div>

                        <?php if ($data_edit): ?>
                            <button type="submit" name="update_stok" class="btn btn-success w-100 fw-bold">
                                Simpan Perubahan
                            </button>
                            <a href="efootball.php" class="btn btn-secondary w-100 mt-2">
                                Batal Edit
                            </a>
                        <?php else: ?>
                            <button type="submit" name="tambah_stok" class="btn btn-primary w-100 fw-bold">
                                Simpan Stok
                            </button>
                        <?php endif; ?>

                    </form>
                </div>
            </div>
        </div>

        <!-- TABEL DAFTAR STOK -->
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-header bg-dark text-white fw-bold py-3 rounded-top-4">
                    Daftar Stok Akun eFootball
                </div>

                <div class="card-body p-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Gambar</th>
                                    <th>Detail Akun</th>
                                    <th>Harga</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php
                                $no = 1;
                                $data = mysqli_query($koneksi, "SELECT * FROM pes ORDER BY id_pes DESC");

                                if ($data && mysqli_num_rows($data) > 0):
                                    while ($row = mysqli_fetch_assoc($data)):
                                        $id_row = (int) $row['id_pes'];
                                        $raw_gambar = $row['foto'] ?? '';

                                        $daftar_file = json_decode($raw_gambar, true);
                                        if (!is_array($daftar_file)) {
                                            $daftar_file = !empty($raw_gambar) ? [$raw_gambar] : [];
                                        }

                                        $foto_pertama = $daftar_file[0] ?? '';
                                        $gambar_aman = htmlspecialchars(basename((string) $foto_pertama), ENT_QUOTES, 'UTF-8');
                                        $jumlah_foto = count($daftar_file);
                                        $status_row = strtolower(trim((string) ($row['status'] ?? 'tersedia')));
                                        if (!in_array($status_row, ['tersedia', 'pending', 'terjual'], true)) {
                                            $status_row = 'tersedia';
                                        }
                                        $label_status = ucfirst($status_row);
                                        $warna_status = $status_row === 'pending' ? 'bg-warning text-dark' : ($status_row === 'terjual' ? 'bg-danger' : 'bg-success');
                                ?>
                                <tr>
                                    <td><?= $no++; ?></td>

                                    <td>
                                        <?php if ($gambar_aman !== ''): ?>
                                            <img src="<?= BASE_URL ?>/bin/img_stok/efootball/<?= $gambar_aman; ?>"
                                                 alt="Akun" width="80" class="rounded"
                                                 loading="lazy" decoding="async">

                                            <?php if ($jumlah_foto > 1): ?>
                                                <div class="badge bg-dark mt-1">+<?= $jumlah_foto - 1; ?> foto</div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted small">Tidak ada foto</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <strong><?= htmlspecialchars($row['judul'] ?: 'Akun eFootball', ENT_QUOTES, 'UTF-8'); ?></strong><br>
                                        <span class="badge bg-info text-dark">eFootball</span>

                                        <div class="small mt-1">
                                            <div><strong>Email:</strong> <?= htmlspecialchars($row['email'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></div>
                                            <div><strong>Password:</strong> <?= htmlspecialchars($row['password'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></div>
                                            <div><strong>Kartu Epic:</strong> <?= (int) ($row['jumlah_epic'] ?? 0); ?></div>
                                            <div><strong>Kartu Showtime:</strong> <?= (int) ($row['jumlah_showtime'] ?? 0); ?></div>
                                        </div>

                                        <p class="small text-muted mb-0 mt-1">
                                            <?= nl2br(htmlspecialchars($row['deskripsi'] ?? '', ENT_QUOTES, 'UTF-8')); ?>
                                        </p>
                                    </td>

                                    <td class="fw-bold text-success">
                                        Rp <?= number_format((float) $row['harga'], 0, ',', '.'); ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= $warna_status; ?>"><?= $label_status; ?></span>
                                    </td>

                                    <!-- TOMBOL EDIT DAN HAPUS MENYAMPING -->
                                    <td>
                                        <div class="d-flex flex-row gap-2 align-items-center">
                                            <a href="?edit=<?= $id_row; ?>" class="btn btn-warning btn-sm">
                                                Edit
                                            </a>

                                            <a href="?hapus=<?= $id_row; ?>" class="btn btn-danger btn-sm"
                                               onclick="return confirm('Hapus stok ini?')">
                                                Hapus
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php
                                    endwhile;
                                else:
                                ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">
                                            Stok kosong
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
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

<!-- BOOTSTRAP JAVASCRIPT -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" defer></script>

</body>
</html>