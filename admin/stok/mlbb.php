<?php
session_start();
require_once dirname(__DIR__, 2) . "/bin/database.php";
require_once dirname(__DIR__, 2) . "/bin/auth.php";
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

// Proses Edit Stok
if (isset($_POST['update_ml'])) {
    $id_ml = (int) $_POST['id_ml'];
    $judul = $_POST['judul'];
    $rank = $_POST['rank'];
    $jumlah_skin = (int) $_POST['jumlah_skin'];
    $harga = (int) $_POST['harga'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $deskripsi = $_POST['deskripsi'];

    $stmt = mysqli_prepare($koneksi, "UPDATE ml SET judul=?, `rank`=?, jumlah_skin=?, harga=?, email=?, password=?, deskripsi=? WHERE id_ml=?");
    mysqli_stmt_bind_param($stmt, "ssiisssi", $judul, $rank, $jumlah_skin, $harga, $email, $password, $deskripsi, $id_ml);

    if (mysqli_stmt_execute($stmt)) {
        echo "<script>alert('Informasi stok berhasil diperbarui!'); window.location='mlbb.php';</script>";
    } else {
        echo "<script>alert('Gagal memperbarui informasi stok!'); window.location='mlbb.php';</script>";
    }
    mysqli_stmt_close($stmt);
    exit;
}

$filter_tampil = (($_GET['tampil'] ?? 'belum') === 'semua') ? 'semua' : 'belum';
$data_stok    = [];
$data_tampil  = [];

// Angka penjualan dari agregasi SQL berdasarkan kolom status akun game
$status_norm    = "COALESCE(LOWER(TRIM(status)), '')";
$status_terjual = "('terjual', 'sold', 'laku', '1')";
$res_total = mysqli_query($koneksi, "SELECT
    SUM(CASE WHEN $status_norm IN $status_terjual THEN 1 ELSE 0 END) AS total_terjual,
    SUM(CASE WHEN $status_norm NOT IN ('terjual', 'sold', 'laku', '1', 'pending') THEN 1 ELSE 0 END) AS total_tersedia
FROM ml");
$row_total      = $res_total ? mysqli_fetch_assoc($res_total) : null;
$total_terjual  = (int) ($row_total['total_terjual'] ?? 0);
$total_tersedia = (int) ($row_total['total_tersedia'] ?? 0);

$res_all = mysqli_query($koneksi, "SELECT * FROM ml ORDER BY id_ml DESC");
if ($res_all && mysqli_num_rows($res_all) > 0) {
    while ($item = mysqli_fetch_assoc($res_all)) {
        $val_status    = strtolower(trim((string) ($item['status'] ?? '')));
        $sudah_terjual = in_array($val_status, ['terjual', 'sold', 'laku', '1'], true);

        if (!$sudah_terjual && $val_status !== 'pending') {
            $data_stok[] = $item;
        }

        if ($filter_tampil === 'semua' || !$sudah_terjual) {
            $data_tampil[] = $item;
        }
    }
}

// Rentang harga dan rank terlaris dari agregasi SQL atas baris terjual
$frekuensi_rentang_harga = [
    '< Rp 100.000'            => 0,
    'Rp 100.000 - Rp 250.000' => 0,
    'Rp 250.001 - Rp 500.000' => 0,
    '> Rp 500.000'            => 0,
];

$res_rentang = mysqli_query($koneksi, "SELECT
    SUM(CASE WHEN harga < 100000 THEN 1 ELSE 0 END) AS bawah,
    SUM(CASE WHEN harga >= 100000 AND harga <= 250000 THEN 1 ELSE 0 END) AS menengah_bawah,
    SUM(CASE WHEN harga > 250000 AND harga <= 500000 THEN 1 ELSE 0 END) AS menengah_atas,
    SUM(CASE WHEN harga > 500000 THEN 1 ELSE 0 END) AS atas
FROM ml WHERE $status_norm IN $status_terjual");
$row_rentang = $res_rentang ? mysqli_fetch_assoc($res_rentang) : null;
if ($row_rentang) {
    $frekuensi_rentang_harga = [
        '< Rp 100.000'            => (int) ($row_rentang['bawah'] ?? 0),
        'Rp 100.000 - Rp 250.000' => (int) ($row_rentang['menengah_bawah'] ?? 0),
        'Rp 250.001 - Rp 500.000' => (int) ($row_rentang['menengah_atas'] ?? 0),
        '> Rp 500.000'            => (int) ($row_rentang['atas'] ?? 0),
    ];
}

$frekuensi_rank = [];
$res_rank = mysqli_query($koneksi, "SELECT CASE WHEN TRIM(COALESCE(`rank`, '')) = '' THEN 'Tidak Diketahui' ELSE TRIM(`rank`) END AS nama, COUNT(*) AS jumlah
FROM ml WHERE $status_norm IN $status_terjual
GROUP BY nama ORDER BY jumlah DESC");
if ($res_rank) {
    while ($r = mysqli_fetch_assoc($res_rank)) {
        $frekuensi_rank[(string) $r['nama']] = (int) $r['jumlah'];
    }
}

$rank_terlaris_list = [];
if (!empty($frekuensi_rank)) {
    $max_rank = max($frekuensi_rank);
    foreach ($frekuensi_rank as $r_name => $r_count) {
        if ($r_count === $max_rank) {
            $rank_terlaris_list[] = $r_name . " (" . $r_count . ")";
        }
    }
}

$rentang_terlaris_list = [];
if ($total_terjual > 0) {
    $max_rentang = max($frekuensi_rentang_harga);
    if ($max_rentang > 0) {
        foreach ($frekuensi_rentang_harga as $range_label => $range_count) {
            if ($range_count === $max_rentang) {
                $rentang_terlaris_list[] = $range_label . " (" . $range_count . ")";
            }
        }
    }
}

$teks_rank_terlaris = !empty($rank_terlaris_list) ? implode(', ', $rank_terlaris_list) : 'Belum ada data terjual';
$teks_rentang_terlaris = !empty($rentang_terlaris_list) ? implode(', ', $rentang_terlaris_list) : 'Belum ada data terjual';

// Export CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $filename = "statistik_mlbb_" . date("Y-m-d") . ".csv";
    header("Content-Type: text/csv; charset=utf-8");
    header("Content-Disposition: attachment; filename=\"$filename\"");
    header("Pragma: no-cache");
    header("Expires: 0");

    $output = fopen("php://output", "w");
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

    fputcsv($output, ['RINGKASAN STATISTIK MLBB']);
    fputcsv($output, ['Metrik', 'Nilai']);
    fputcsv($output, ['Akun Tersedia', (int) $total_tersedia]);
    fputcsv($output, ['Akun Terjual', (int) $total_terjual]);
    fputcsv($output, ['Jenis Akun Paling Laku', $teks_rank_terlaris]);
    fputcsv($output, ['Rentang Harga Sering Laku', $teks_rentang_terlaris]);
    fputcsv($output, []);

    fputcsv($output, ['DISTRIBUSI RENTANG HARGA TERJUAL']);
    fputcsv($output, ['Rentang Harga', 'Jumlah Terjual']);
    foreach ($frekuensi_rentang_harga as $label_range => $jml_range) {
        fputcsv($output, [$label_range, (int) $jml_range]);
    }
    fputcsv($output, []);

    fputcsv($output, ['DETAIL DATA AKUN MLBB']);
    fputcsv($output, ['ID', 'Judul', 'Rank', 'Jumlah Skin', 'Harga (Rp)']);

    $res_csv = mysqli_query($koneksi, "SELECT id_ml, judul, rank, jumlah_skin, harga FROM ml ORDER BY id_ml DESC");
    if ($res_csv) {
        while ($d = mysqli_fetch_assoc($res_csv)) {
            fputcsv($output, [
                (int) $d['id_ml'],
                $d['judul'],
                $d['rank'],
                (int) $d['jumlah_skin'],
                (float) $d['harga'],
            ]);
        }
    }

    fclose($output);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/bin/logo/logo.png">
    <title>AMP STORE - Stok MLBB</title>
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
                        <li><a class="dropdown-item active" aria-current="true" href="<?= BASE_URL ?>/admin/stok/mlbb.php">Mobile Legends</a></li>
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

<!-- STATISTIK & DAFTAR STOK -->
<div class="container my-5">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h5 class="fw-bold mb-0">Statistik Penjualan MLBB</h5>
        <div class="d-flex flex-wrap gap-2">
            <form method="GET" class="d-inline">
                <select name="tampil" class="form-select form-select-sm fw-semibold" onchange="this.form.submit()" aria-label="Filter tampilan stok">
                    <option value="belum" <?= $filter_tampil === 'belum' ? 'selected' : ''; ?>>Belum Terjual</option>
                    <option value="semua" <?= $filter_tampil === 'semua' ? 'selected' : ''; ?>>Semua Akun</option>
                </select>
            </form>
            <a href="?export=csv" class="btn btn-success btn-sm fw-semibold">Export ke .csv</a>
            
        </div>
    </div>

    <!-- Ringkasan Statistik -->
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3 mb-4">
        <div class="col">
            <div class="card stat-card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small fw-semibold">Akun Tersedia</div>
                    <div class="fs-3 fw-bold text-primary mt-1"><?= $total_tersedia; ?></div>
                    <div class="small text-muted">Siap dijual</div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card stat-card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small fw-semibold">Akun Terjual</div>
                    <div class="fs-3 fw-bold text-success mt-1"><?= $total_terjual; ?></div>
                    <div class="small text-muted">Total terjual</div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card stat-card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small fw-semibold">Jenis Akun Paling Laku</div>
                    <div class="fs-6 fw-bold text-dark mt-2">
                        <?= htmlspecialchars($teks_rank_terlaris, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                    <div class="small text-muted mt-1">Berdasarkan rank akun terjual</div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card stat-card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small fw-semibold">Rentang Harga Sering Laku</div>
                    <div class="fs-6 fw-bold text-dark mt-2">
                        <?= htmlspecialchars($teks_rentang_terlaris, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                    <div class="small text-muted mt-1">Berdasarkan harga terjual</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Distribusi Rentang Harga -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body py-3 px-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-semibold small text-muted">Distribusi Rentang Harga Terjual:</span>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($frekuensi_rentang_harga as $label_range => $jml_range): ?>
                        <span class="badge bg-light text-dark border px-3 py-2">
                            <?= htmlspecialchars($label_range, ENT_QUOTES, 'UTF-8'); ?>: <strong><?= (int) $jml_range; ?></strong>
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Daftar Stok -->
    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
        <?php
        if (!empty($data_tampil)) {
            foreach ($data_tampil as $row) {
                $id_row = (int) $row['id_ml'];
                $raw_gambar = $row['gambar'] ?? '';

                $daftar_file = json_decode($raw_gambar, true);
                if (!is_array($daftar_file)) {
                    $daftar_file = !empty($raw_gambar) ? [$raw_gambar] : [];
                }

                $foto_pertama = $daftar_file[0] ?? '';
                $gambar_aman = htmlspecialchars(basename((string) $foto_pertama), ENT_QUOTES, 'UTF-8');
                $jumlah_foto = count($daftar_file);
                $src_poster = $gambar_aman !== ''
                    ? BASE_URL . "/bin/img_stok/mlbb/" . $gambar_aman
                    : BASE_URL . "/bin/logo/logo.png";
                $status_row = strtolower(trim((string) ($row['status'] ?? 'tersedia')));
                if (!in_array($status_row, ['tersedia', 'pending', 'terjual'], true)) {
                    $status_row = 'tersedia';
                }
                $label_status = ucfirst($status_row);
                $warna_status = $status_row === 'pending' ? 'bg-warning text-dark' : ($status_row === 'terjual' ? 'bg-danger' : 'bg-success');
        ?>
        <div class="col">
            <div class="card card-stok h-100 border rounded-4 overflow-hidden shadow-sm">
                <a href="../tambah/mlbb.php?edit=<?= $id_row; ?>" class="card-link-wrapper text-decoration-none">
                <div class="position-relative">
                    <img src="<?= $src_poster; ?>" class="card-img-top poster-stok" alt="<?= htmlspecialchars($row['judul'], ENT_QUOTES, 'UTF-8'); ?>" loading="lazy" decoding="async">
                    <?php if ($jumlah_foto > 1): ?>
                        <span class="badge bg-dark position-absolute top-0 end-0 m-2">+<?= $jumlah_foto - 1; ?> foto</span>
                    <?php endif; ?>
                </div>
                <div class="card-body d-flex flex-column">
                    <div class="mb-2">
                        <span class="badge bg-info text-dark">Rank: <?= htmlspecialchars($row['rank'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="badge <?= $warna_status; ?>"><?= $label_status; ?></span>
                    </div>
                    <h6 class="card-title fw-bold mb-2">
                        <?= htmlspecialchars($row['judul'], ENT_QUOTES, 'UTF-8'); ?>
                    </h6>
                    <div class="fw-bold text-success fs-6 mt-auto">
                        Rp <?= number_format((float) $row['harga'], 0, ',', '.'); ?>
                    </div>
                </div>
                </a>
                <div class="px-3 pb-3">
                    <button
                        type="button"
                        class="btn btn-warning btn-sm w-100 fw-semibold"
                        data-bs-toggle="modal"
                        data-bs-target="#modalEditML"
                        data-id="<?= $id_row; ?>"
                        data-judul="<?= htmlspecialchars($row['judul'], ENT_QUOTES, 'UTF-8'); ?>"
                        data-rank="<?= htmlspecialchars($row['rank'], ENT_QUOTES, 'UTF-8'); ?>"
                        data-skin="<?= (int) $row['jumlah_skin']; ?>"
                        data-harga="<?= (int) $row['harga']; ?>"
                        data-email="<?= htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8'); ?>"
                        data-password="<?= htmlspecialchars($row['password'], ENT_QUOTES, 'UTF-8'); ?>"
                        data-deskripsi="<?= htmlspecialchars($row['deskripsi'], ENT_QUOTES, 'UTF-8'); ?>">
                        Edit
                    </button>
                </div>
            </div>
        </div>
        <?php
            }
        } else {
            echo "<div class='col-12'><div class='text-center text-muted py-5'>" . ($filter_tampil === 'semua' ? 'Stok kosong' : 'Tidak ada akun belum terjual') . "</div></div>";
        }
        ?>
    </div>
</div>

<!-- MODAL EDIT -->
<div class="modal fade" id="modalEditML" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Stok MLBB</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_ml" id="edit_id_ml">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Judul Akun</label>
                            <input type="text" name="judul" id="edit_judul" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Rank</label>
                            <select name="rank" id="edit_rank" class="form-select" required>
                                <option value="Epic">Epic</option>
                                <option value="Legend">Legend</option>
                                <option value="Mythic">Mythic</option>
                                <option value="Mythical Honor">Mythical Honor</option>
                                <option value="Mythical Glory">Mythical Glory</option>
                                <option value="Mythical Immortal">Mythical Immortal</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Jumlah Skin</label>
                            <input type="number" name="jumlah_skin" id="edit_skin" class="form-control" min="0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Harga</label>
                            <input type="number" name="harga" id="edit_harga" class="form-control" min="0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="text" name="email" id="edit_email" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Password</label>
                            <input type="text" name="password" id="edit_password" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="deskripsi" id="edit_deskripsi" class="form-control" rows="4"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="update_ml" class="btn btn-warning fw-semibold">Simpan Perubahan</button>
                </div>
            </form>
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
<script>
document.getElementById('modalEditML').addEventListener('show.bs.modal', function (event) {
    const button = event.relatedTarget;

    document.getElementById('edit_id_ml').value = button.dataset.id;
    document.getElementById('edit_judul').value = button.dataset.judul;
    document.getElementById('edit_rank').value = button.dataset.rank;
    document.getElementById('edit_skin').value = button.dataset.skin;
    document.getElementById('edit_harga').value = button.dataset.harga;
    document.getElementById('edit_email').value = button.dataset.email;
    document.getElementById('edit_password').value = button.dataset.password;
    document.getElementById('edit_deskripsi').value = button.dataset.deskripsi;
});
</script>
</body>
</html>