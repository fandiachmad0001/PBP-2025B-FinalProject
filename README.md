# AMP STORE — PBP 2025B Final Project

Website marketplace jual beli akun game berbasis web (PHP + MySQL) untuk tugas akhir mata kuliah Pemrograman Berbasis Platform (PBP).

Game yang tersedia: **Mobile Legends: Bang Bang, Free Fire, dan eFootball**.

- 🌐 **Website:** https://amp-store.gamer.gd/
- 💻 **Source code:** https://github.com/fandiachmad0001/PBP-2025B-FinalProject/tree/main

### Tim Pengembang

Dosen pengampu: **Rifqi Abdillah, S.Tr.T., M.Kom.** — Universitas Negeri Surabaya

| Nama | NIM |
|---|---|
| M. Rizky Anugrah Pratama | 25051204195 |
| Fandi Achmad | 25051204161 |
| M. Ferdinand Rafsanjani Kemala | 25051204159 |
| Nur Ihkwanul Hakim | 25051204189 |

---

## Deskripsi Singkat Proyek

AMP STORE adalah platform marketplace untuk membeli akun game secara online. Pengunjung dapat melihat katalog akun yang tersedia, sedangkan pengguna yang sudah login dapat membeli akun melalui pembayaran online (Midtrans), melihat riwayat pembelian, dan menerima detail akun yang dibeli melalui email. Admin dapat mengelola stok akun, melihat pemesanan yang masuk, dan membatalkan pemesanan yang masih diproses.

Website memiliki tiga level akses:

| Level | Keterangan |
|---|---|
| **Tamu (belum login)** | Melihat halaman utama dan katalog akun per game (`item/`). |
| **Pelanggan** | Login/register, membeli akun, melihat riwayat pembelian, mengubah informasi pribadi, dan halaman panduan jual akun via WhatsApp admin (`pelanggan/`). |
| **Admin** | Mengelola stok akun (tambah, edit, hapus, export CSV), melihat dan membatalkan pemesanan (`admin/`). Hak akses diatur di `bin/auth.php` (`require_login()`, `require_admin()`, `require_guest()`). |

Alur pembelian secara singkat:

```
Pelanggan memilih akun → stok diklaim (status: pending)
  → transaksi & pemesanan dibuat (Pending/Diproses)
  → pembayaran via Midtrans Snap (QRIS / Transfer Bank / E-Wallet)
  → notifikasi Midtrans (bin/notifikasi_midtrans.php) memverifikasi signature
  → status menjadi Berhasil → detail akun dikirim ke email pembeli
  → status menjadi Gagal/kedaluwarsa → stok dikembalikan menjadi tersedia
```

---

## Fitur-Fitur Utama

### Untuk pengunjung & pelanggan

- **Katalog akun per game** — Mobile Legends (`item/mlbb/mlbb.php`, `pelanggan/games/mlbb.php`), Free Fire, dan eFootball, hanya menampilkan stok berstatus `tersedia`.
- **Pencarian & filter** — cari berdasarkan judul, filter rank (MLBB), range harga, dan range jumlah skin/item.
- **Detail akun** — deskripsi, spesifikasi akun, harga, dan gambar/screenshot akun.
- **Register & login manual** — username dan email unik, password disimpan sebagai hash (`password_hash(PASSWORD_DEFAULT)`) di tabel `akun`, role otomatis `pelanggan`.
- **Login dengan Google (OAuth)** — tombol "Login with Google" di halaman login/register, callback di `google-callback.php` (validasi `state`, email Google harus terverifikasi, akun baru otomatis dibuat dengan role `pelanggan` dan ditautkan via `firebase_uid`).
- **Reset password via OTP email** — kode OTP 6 digit dikirim melalui email (PHPMailer + Gmail SMTP), disimpan sebagai hash SHA-256 di tabel `otp_reset`, berlaku 10 menit. Halaman: `reset.php`.
- **Pembayaran online (Midtrans Snap)** — metode QRIS, Transfer Bank, dan E-Wallet (DANA/OVO/GoPay) melalui `bin/pembayaran.php`. Stok diklaim menjadi `pending` saat checkout agar tidak terbeli dua kali.
- **Halaman hasil pembayaran** — `bin/hasil_pembayaran.php` mengecek status langsung ke Midtrans bila masih `Pending`, menampilkan detail transaksi, dan memicu pengiriman detail akun ke email.
- **Notifikasi otomatis (webhook Midtrans)** — `bin/notifikasi_midtrans.php` memverifikasi signature, mengubah status transaksi menjadi `Berhasil`/`Pending`/`Gagal`/`Refund`, memperbarui status pemesanan, mengembalikan stok bila gagal/kedaluwarsa, dan mengirim detail akun ke email pembeli bila berhasil (dengan pengaman anti-kirim-ganda lewat kolom `email_terkirim_at`).
- **Riwayat pembelian** — `pelanggan/history.php`, hanya menampilkan transaksi milik pengguna yang sedang login.
- **Informasi pribadi** — `pelanggan/updateuser.php`: mengubah username/email dan mengganti password.
- **Jual akun** — `pelanggan/jualakun.php`: panduan menjual akun melalui admin via WhatsApp.

### Untuk admin

- **Dashboard admin** — `admin/index.php` (khusus role `admin`).
- **Tambah stok akun** — `admin/tambah/mlbb.php`, `freefire.php`, `efootball.php`, lengkap dengan upload banyak gambar (JPG/JPEG/PNG/WEBP/GIF) ke `bin/img_stok/<game>/`:
  - MLBB: judul, rank, jumlah skin, harga, email, password, deskripsi, gambar.
  - Free Fire: judul, skin senjata, season, harga, deskripsi, foto, email, password.
  - eFootball: judul, harga, deskripsi, foto, email, password, jumlah epic, jumlah showtime.
- **Kelola stok** — `admin/stok/*.php`: melihat semua stok beserta statusnya, edit data stok, dan export stok ke CSV.
- **Kelola pemesanan** — `admin/pemesanan/*.php`: melihat daftar pemesanan (tabel `pemesanan` yang terhubung dengan `transaksi`) dan membatalkan pemesanan yang masih `Diproses`.

### Teknologi yang digunakan

| Komponen | Teknologi |
|---|---|
| Bahasa & server | PHP 8.x (XAMPP/Apache), MySQL/MariaDB (MySQLi) |
| Frontend | Bootstrap 5.3 (CDN), Tailwind CSS 3.4 (build lokal, tanpa preflight agar tidak mengganggu Bootstrap), Google Fonts (Chakra Petch & Orbitron) |
| Autentikasi | PHP Session, Google OAuth (`google/apiclient`) |
| Pembayaran | Midtrans Snap & webhook (`midtrans/midtrans-php`) |
| Email | PHPMailer + Gmail SMTP (`phpmailer/phpmailer`) |
| Dependency manager | Composer (`composer.json`) dan npm (`package.json`, khusus build Tailwind) |

---

## Cara Menjalankan Website (Setup)

### Persyaratan

- [XAMPP](https://www.apachefriends.org/) (Apache + PHP 8.x + MySQL/MariaDB), atau server PHP lain yang setara
- [Composer](https://getcomposer.org/)
- Node.js (opsional, hanya untuk me-rebuild Tailwind CSS — file hasil build `assets/tailwind.css` sudah ada di repo)
- Browser modern dan koneksi internet (untuk CDN Bootstrap, Google Fonts, Midtrans, dan Google OAuth)

### Langkah-langkah

1. **Salin/clone project ke folder web server**, misalnya ke `C:\xampp\htdocs\updateui`:

   ```powershell
   cd C:\xampp\htdocs
   git clone <URL-REPOSITORY-GITHUB-KELOMPOK> updateui
   ```

   Nama folder bebas — `BASE_URL` terdeteksi otomatis di `bin/database.php` berdasarkan `DOCUMENT_ROOT`, jadi tidak perlu mengubah path di file PHP.

2. **Jalankan Apache dan MySQL** dari XAMPP Control Panel.

3. **Install dependency PHP** (Midtrans, Google API Client, PHPMailer):

   ```powershell
   cd C:\xampp\htdocs\updateui
   composer install
   ```

4. **(Opsional) Rebuild Tailwind CSS** — hanya diperlukan bila mengubah kelas Tailwind di file PHP/CSS:

   ```powershell
   npm install
   npx tailwindcss -i ./src/tailwind-input.css -o ./assets/tailwind.css --config ./tailwind.config.js
   ```

5. **Siapkan database.**

   Konfigurasi koneksi ada di `bin/database.php` pada variabel `$host`, `$user`, `$password`, dan `$database`. Secara default file tersebut menunjuk ke database hosting yang dipakai kelompok; untuk menjalankan lokal, ubah nilainya, contohnya:

   ```php
   $host     = "localhost";
   $user     = "root";
   $password = "";              // password MySQL lokal XAMPP
   $database = "amp_store";
   ```

   Buat database-nya, lalu jalankan skema tabel berikut (disusun dari query yang dipakai aplikasi — tabel `akun`, `ml`, `ff`, `pes`, `transaksi`, `pemesanan`, `otp_reset`):

   ```sql
   CREATE DATABASE IF NOT EXISTS amp_store CHARACTER SET utf8mb4;
   USE amp_store;

   CREATE TABLE akun (
     id_akun      INT AUTO_INCREMENT PRIMARY KEY,
     username     VARCHAR(50)  NOT NULL UNIQUE,
     email        VARCHAR(255) NULL UNIQUE,
     password     VARCHAR(255) NULL,            -- NULL untuk akun Google
     role         VARCHAR(20)  NOT NULL DEFAULT 'pelanggan',  -- 'admin' | 'pelanggan'
     firebase_uid VARCHAR(255) NULL,
     auth_provider VARCHAR(50) NOT NULL DEFAULT 'local'       -- 'local' | 'google'
   );

   CREATE TABLE ml (
     id_ml        INT AUTO_INCREMENT PRIMARY KEY,
     judul        VARCHAR(255) NOT NULL,
     `rank`       VARCHAR(50)  NULL,
     jumlah_skin  INT NOT NULL DEFAULT 0,
     harga        INT NOT NULL DEFAULT 0,
     email        VARCHAR(255) NULL,
     password     VARCHAR(255) NULL,
     deskripsi    TEXT NULL,
     gambar       TEXT NULL,                     -- nama file gambar (JSON)
     status       VARCHAR(20) NOT NULL DEFAULT 'tersedia'  -- tersedia | pending | terjual
   );

   CREATE TABLE ff (
     id_ff        INT AUTO_INCREMENT PRIMARY KEY,
     Judul        VARCHAR(255) NOT NULL,
     skin_senjata INT NOT NULL DEFAULT 0,
     season       INT NOT NULL DEFAULT 0,
     harga        INT NOT NULL DEFAULT 0,
     deskripsi    TEXT NULL,
     foto         TEXT NULL,                     -- nama file gambar (JSON)
     email        VARCHAR(255) NULL,
     password     VARCHAR(255) NULL,
     status       VARCHAR(20) NOT NULL DEFAULT 'tersedia'
   );

   CREATE TABLE pes (
     id_pes          INT AUTO_INCREMENT PRIMARY KEY,
     judul           VARCHAR(255) NOT NULL,
     harga           INT NOT NULL DEFAULT 0,
     deskripsi       TEXT NULL,
     foto            TEXT NULL,                  -- nama file gambar (JSON)
     email           VARCHAR(255) NULL,
     password        VARCHAR(255) NULL,
     jumlah_epic     INT NOT NULL DEFAULT 0,
     jumlah_showtime INT NOT NULL DEFAULT 0,
     status          VARCHAR(20) NOT NULL DEFAULT 'tersedia'
   );

   CREATE TABLE transaksi (
     id_transaksi     INT AUTO_INCREMENT PRIMARY KEY,
     id_pembeli       INT NOT NULL,
     produk_pembelian VARCHAR(255) NOT NULL,
     metode_pembayaran VARCHAR(100) NULL,
     total_harga      DECIMAL(15,2) NOT NULL DEFAULT 0,
     email            VARCHAR(255) NULL,
     jenis_game       VARCHAR(50) NULL,
     id_produk        INT NULL,
     status_transaksi VARCHAR(20) NOT NULL DEFAULT 'Pending', -- Pending | Berhasil | Gagal | Refund
     order_id         VARCHAR(100) NOT NULL UNIQUE,
     snap_token       VARCHAR(255) NULL,
     transaction_id   VARCHAR(255) NULL,
     email_terkirim_at DATETIME NULL,
     tanggal_transaksi TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
   );

   CREATE TABLE pemesanan (
     id_pemesanan     INT AUTO_INCREMENT PRIMARY KEY,
     id_transaksi     INT NOT NULL UNIQUE,
     order_id         VARCHAR(100) NOT NULL UNIQUE,
     id_pembeli       INT NOT NULL,
     email_pembeli    VARCHAR(255) NULL,
     jenis_game       VARCHAR(50) NULL,
     id_produk        INT NULL,
     produk_pembelian VARCHAR(255) NULL,
     total_harga      DECIMAL(15,2) NOT NULL DEFAULT 0,
     status_pemesanan VARCHAR(20) NOT NULL DEFAULT 'Diproses', -- Diproses | Selesai | Dibatalkan
     kedaluwarsa_at   DATETIME NULL
   );

   CREATE TABLE otp_reset (
     id_akun        INT PRIMARY KEY,
     otp_hash       CHAR(64) NOT NULL,
     otp_expires_at DATETIME NOT NULL,
     percobaan      INT NOT NULL DEFAULT 0,
     dibuat_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                      ON UPDATE CURRENT_TIMESTAMP
   );
   ```

   Buat minimal satu akun admin (ganti passwordnya dengan password asli kelompok):

   ```sql
   INSERT INTO akun (username, email, password, role)
   VALUES ('admin', 'admin@ampstore.local',
           'isi_hash_password', 'admin');
   ```

   Hash di atas dapat dibuat dengan perintah:

   ```powershell
   php -r "echo password_hash('ganti_password_admin', PASSWORD_DEFAULT);"
   ```

6. **Isi konfigurasi rahasia di `bin/secrets.php`.** File ini sudah ada dan termasuk di `.gitignore` (jangan ikut di-commit ke GitHub). Strukturnya:

   ```php
   <?php
   return [
       'google' => [
           'client_id'     => '<client_id Google OAuth>',
           'client_secret' => '<client_secret Google OAuth>',
       ],
       'midtrans' => [
           'server_key'    => '<server key Midtrans>',
           'signature_key' => '<signature key Midtrans>',
       ],
       'gmail' => [
           'host'       => 'smtp.gmail.com',
           'port'       => 587,
           'encryption' => 'tls',
           'username'   => '<email pengirim>',
           'password'   => '<app password Gmail>',
           'from_email' => '<email pengirim>',
           'from_name'  => 'AMP STORE',
       ],
   ];
   ```

   Isi sesuai akun masing-masing:
   - **Google OAuth** (`bin/google-config.php`): buat project di [Google Cloud Console](https://console.cloud.google.com/apis/credentials), lalu daftarkan redirect URI `http://localhost/<nama-folder-project>/google-callback.php`.
   - **Midtrans** (`bin/midtrans.php`): salin Server Key & Signature Key dari dashboard Midtrans (sandbox untuk testing; di kode status produksi masih `false`/sandbox).
   - **Gmail SMTP** (`bin/email.php`, `bin/mail_config.php`): gunakan *App Password* Gmail, bukan password akun biasa.
   - Daftarkan URL notifikasi/webhook Midtrans ke `http(s)://<host>/<nama-folder-project>/bin/notifikasi_midtrans.php`. Webhook tidak bisa menjangkau `localhost`, jadi saat pengembangan lokal status transaksi juga dicek langsung pada halaman hasil pembayaran.

7. **Buka website di browser:**

   ```
   http://localhost/updateui/
   ```

   (sesuaikan `updateui` dengan nama folder project). Daftar akun pelanggan baru melalui halaman Register, atau login dengan akun admin yang dibuat pada langkah 5 untuk mengisi stok di menu admin.

### Struktur Folder (ringkas)

```
updateui/
├── index.php            Halaman utama (tamu)
├── login.php, register.php, reset.php, google-callback.php
├── item/                Katalog publik per game (mlbb, freefire, efootball)
├── pelanggan/           Halaman pelanggan (index, games/, history, updateuser, jualakun)
├── admin/               Halaman admin (index, stok/, tambah/, pemesanan/)
├── bin/                 database.php, auth.php, pembayaran.php, pemesanan.php,
│                        midtrans.php, notifikasi_midtrans.php, hasil_pembayaran.php,
│                        email.php, google-config.php, secrets.php (tidak di-commit)
├── screenshots/         Screenshot tampilan website untuk README ini
├── css/                 user.css, admin.css, game.css
├── assets/              tailwind.css (hasil build)
├── src/                 tailwind-input.css (sumber Tailwind)
├── composer.json / package.json
└── vendor/, node_modules/   (hasil `composer install` / `npm install`)
```


## Screenshot Tampilan Website

Screenshot diambil dari website yang sedang berjalan (https://amp-store.gamer.gd/) dan disimpan di folder [`screenshots/`](screenshots/). Bagian browser (tab & address bar) telah di-crop agar tampilan website terlihat jelas.

### 1. Halaman Utama (tamu)

![Halaman Utama AMP STORE](screenshots/beranda.jpg)

### 2. Pilihan Game di Beranda

![Pilihan game Mobile Legends, Free Fire, dan eFootball di beranda](screenshots/beranda-pilihan-game.jpg)

### 3. Halaman Register

![Halaman Register AMP STORE](screenshots/register.jpg)

### 4. Halaman Login

![Halaman Login AMP STORE](screenshots/login.jpg)

### 5. Home Utama Pelanggan (setelah login)

![Home utama pelanggan AMP STORE](screenshots/dashboard-pelanggan.jpg)

### 6. Katalog Akun Mobile Legends (MLBB)

![Katalog akun Mobile Legends](screenshots/katalog-mlbb.jpg)

### 7. Katalog Akun Free Fire

![Katalog akun Free Fire](screenshots/katalog-freefire.jpg)

### 8. Katalog Akun eFootball

![Katalog akun eFootball](screenshots/katalog-efootball.jpg)

### 9. Riwayat Pembelian Pelanggan

![Riwayat pembelian pelanggan](screenshots/riwayat-pembelian.jpg)

### 10. Home Utama Admin

![Home utama admin AMP STORE](screenshots/dashboard-admin.jpg)

### 11. Admin — Lihat Stok & Statistik Penjualan MLBB

![Admin melihat stok dan statistik penjualan MLBB](screenshots/admin-stok-mlbb.jpg)

---

## Hasil Uji Performa

Diuji dengan [PageSpeed Insights](https://pagespeed.web.dev/) pada URL https://amp-store.gamer.gd/ (13 Desember 2026):

| Kategori | Mobile | Desktop |
|---|---|---|
| Performance | 92 | 95 |
| Accessibility | 96 | 94 |
| Best Practices | 100 | 100 |
| SEO | 91 | 91 |

---

## Lisensi

Project dibuat untuk keperluan tugas akhir perkuliahan (PBP 2025B).
