# Bilas — Sistem Pengelolaan Laundry

**Bilas** adalah aplikasi web pengelolaan operasional laundry berbasis **PHP 8.2 (OOP MVC)** dan **MySQL 8.0** tanpa framework eksternal. Dilengkapi perhitungan tarif otomatis (*Strategy & Factory Pattern*), alur status linear, pelacakan publik pelanggan, **QR Code nota + sinkronisasi scan otomatis ke admin**, serta **notifikasi WhatsApp otomatis (gambar QR + rincian nota)** melalui gateway self-hosted `go-whatsapp-web-multidevice`.

---

## Daftar Isi

1. [Fitur Utama](#1-fitur-utama)
2. [Teknologi & Arsitektur OOP](#2-teknologi--arsitektur-oop)
3. [Struktur Proyek](#3-struktur-proyek)
4. [Akun Demo & Skema Database](#4-akun-demo--skema-database)
5. [Cara Menjalankan dengan Docker (Direkomendasikan)](#5-cara-menjalankan-dengan-docker-direkomendasikan)
6. [Cara Menjalankan Manual Tanpa Docker](#6-cara-menjalankan-manual-tanpa-docker)
7. [Konfigurasi WhatsApp Gateway & QR Code](#7-konfigurasi-whatsapp-gateway--qr-code)
8. [Pengujian (Testing)](#8-pengujian-testing)

---

## 1. Fitur Utama

<details>
<summary><strong>Klik untuk melihat daftar lengkap fitur aplikasi</strong></summary>

- **Autentikasi & RBAC (Role-Based Access Control):**
  - Login dengan verifikasi `password_verify()` (`bcrypt`), proteksi CSRF token pada seluruh form `POST`, dan manajemen sesi aman (`session_regenerate_id`).
  - Peran **Admin Laundry** (`admin`) memiliki akses penuh termasuk kelola katalog layanan; **Petugas Operasional** (`petugas`) fokus pada pelanggan, pencatatan pesanan, pembayaran, dan pembaruan status.
- **Dashboard Operasional:**
  - Ringkasan jumlah pesanan aktif, pesanan siap diambil, total pelanggan, omzet lunas, dan daftar pesanan terbaru.
  - Sidebar *sticky* (tidak ikut terscroll) yang dapat dibuka/tutup ke mode ikon dan statusnya tersimpan di `localStorage`.
- **Manajemen Pelanggan & Layanan:**
  - CRUD pelanggan dengan pencarian nama/telepon serta proteksi hapus (`FOREIGN KEY RESTRICT`) jika pelanggan memiliki riwayat transaksi.
  - Alur **+ Pelanggan Baru** langsung dari form *Catat Pesanan Baru* yang otomatis kembali ke halaman pesanan sambil memilih pelanggan baru dan memulihkan draft isian pesanan (`sessionStorage`).
  - CRUD katalog layanan (`kiloan` dan `satuan`).
- **Transaksi Pesanan & Kalkulasi Biaya Otomatis:**
  - Perhitungan estimasi real-time di frontend dan perhitungan resmi ulang di backend:
    - **Kiloan:** pembulatan minimum `1 kg`.
    - **Satuan:** pembulatan ke atas per `pcs` (`ceil`).
    - **Opsi Tambahan:** mendukung tipe biaya `persentase` (mis. Express +25%) dan `tetap` (mis. Pewangi Premium +Rp 5.000).
  - Penomoran kode nota harian otomatis berbasis `MAX + 1` (`BLS-YYYYMMDD-NNN`).
  - Alur status linear: `diterima` → `dicuci` → `disetrika` → `siap_diambil` → `selesai`, lengkap dengan audit trail di tabel `riwayat_status`.
- **QR Code & Pelacakan Publik (`/lacak`):**
  - Setiap halaman detail pesanan (`/pesanan/{id}`) menampilkan **QR Code** dengan tombol **Cetak QR** (CSS `@media print`) dan **Unduh PNG**.
  - Halaman publik `/lacak` memungkinkan pelanggan memantau progres cucian tanpa login, baik lewat input kode nota maupun tombol **Scan QR** (kamera langsung di browser dengan `jsQR`).
  - Ketika pelanggan melakukan scan QR di `/lacak`, tab admin yang sedang aktif otomatis diarahkan ke halaman detail pesanan tersebut (`/pesanan/{id}`) agar admin dapat langsung menekan **Pindahkan ke Selesai**.
- **Notifikasi WhatsApp Otomatis (Self-Hosted GOWA):**
  - Saat pesanan baru dibuat: otomatis mengirim **gambar QR Code** + *caption* rincian nota dan link pelacakan ke WA pelanggan.
  - Saat status dipindahkan ke **Siap Diambil**: otomatis mengirim **gambar QR Code** + *caption* pemberitahuan pengambilan & status pembayaran.
  - Dilengkapi *graceful fallback*: jika gateway WA belum aktif/terhubung, penyimpanan pesanan tetap berjalan normal tanpa error fatal.

</details>

---

## 2. Teknologi & Arsitektur OOP

<details>
<summary><strong>Klik untuk melihat stack teknologi & pola desain OOP yang digunakan</strong></summary>

| Komponen | Teknologi / Implementasi |
| :--- | :--- |
| **Backend** | PHP 8.2 (`strict_types=1`), PSR-4 Autoloader manual di `public/index.php` |
| **Database** | MySQL 8.0 + PDO (`ATTR_EMULATE_PREPARES => false`, Prepared Statements) |
| **Frontend** | HTML5, Vanilla CSS3, Vanilla JS, `qrcode-generator` (MIT), `jsQR` (MIT) |
| **WhatsApp Gateway** | `aldinokemal2104/go-whatsapp-web-multidevice` (GOWA) + `qrencode` |
| **Container** | Docker & Docker Compose (`php:8.2-apache`, `mysql:8.0`, `phpmyadmin:latest`, `GOWA`) |

**Penerapan OOP:**
- **Abstraction & Inheritance:** `App\Core\AbstractUser` diturunkan ke `Admin`, `Petugas`, dan `Pelanggan`; `App\Core\Controller` sebagai *base controller* untuk rendering view, flash message, CSRF, dan otorisasi.
- **Interface & Polymorphism:** `PricingStrategyInterface` diimplementasikan oleh `KiloanPricing` dan `SatuanPricing`, dipilih secara dinamis melalui `PricingFactory::make()`.
- **Repository & Service Layer:** Pemisahan akses database (`src/Repositories/`) dari logika bisnis (`src/Services/`).

</details>

---

## 3. Struktur Proyek

<details>
<summary><strong>Klik untuk melihat struktur direktori lengkap</strong></summary>

```text
bilas-app/
├── docker/
│   ├── database/
│   │   ├── schema.sql          # Skema 7 tabel + foreign key + constraint
│   │   └── seed.sql            # Data awal akun demo, pelanggan, layanan, pesanan
│   └── php/
│       └── Dockerfile          # php:8.2-apache + pdo_mysql + mod_rewrite + qrencode
├── public/
│   ├── .htaccess               # Front controller rewrite ke index.php
│   ├── index.php               # Entry point, PSR-4 autoloader & definisi route
│   └── assets/
│       ├── css/style.css       # Desain UI, sidebar collapsible, print QR
│       └── js/
│           ├── app.js          # Sidebar, estimasi biaya, render/scan QR, polling admin
│           ├── qrcode.min.js   # Generator QR client-side
│           └── jsqr.min.js     # Decoder kamera QR client-side
├── src/
│   ├── Config/Database.php     # Singleton koneksi PDO MySQL
│   ├── Contracts/              # Interface Authenticatable & PricingStrategy
│   ├── Core/                   # AbstractUser, Controller, Router
│   ├── Models/                 # Admin, Petugas, Pelanggan, Layanan, Pesanan
│   ├── Repositories/           # User, Pelanggan, Layanan, Pesanan Repository
│   ├── Services/
│   │   ├── Pricing/            # KiloanPricing, SatuanPricing, PricingFactory
│   │   ├── AuthService.php     # Autentikasi & manajemen sesi
│   │   └── WhatsAppService.php # Integrasi GOWA + generator PNG qrencode
│   ├── Controllers/            # Auth, Dashboard, Pelanggan, Layanan, Pesanan, Tracking
│   └── Views/                  # Layouts (main, auth, public) & views per modul
├── tests/
│   ├── test_plan.md            # Rencana pengujian & catatan hasil
│   └── run_tests.php           # Suite unit & integrasi PDO terotomasi
├── .env.example                # Template variabel lingkungan
├── .gitignore
└── docker-compose.yml          # Orkestrasi app, db, phpmyadmin, whatsapp
```

</details>

---

## 4. Akun Demo & Skema Database

<details>
<summary><strong>Klik untuk melihat akun demo & daftar tabel database</strong></summary>

### Akun Demo (`docker/database/seed.sql`)
Semua akun menggunakan kata sandi **`password`** (tersimpan sebagai hash bcrypt).

| Peran | Email | Kata Sandi | Akses |
| :--- | :--- | :--- | :--- |
| **Admin Laundry** | `admin@bilas.local` | `password` | Penuh (Dashboard, Pesanan, Pelanggan, Layanan) |
| **Petugas Operasional** | `petugas@bilas.local` | `password` | Operasional (tanpa kelola/hapus katalog layanan) |
| **Pelanggan** | `budi@pelanggan.local` | `password` | Pelacakan publik (`/lacak`) |

### Tabel Database (`bilas_laundry`)
1. `users` — akun pengguna dan peran (`admin`, `petugas`, `pelanggan`)
2. `pelanggan` — data kontak pelanggan (terhubung opsional ke `users`)
3. `layanan` — katalog layanan `kiloan` dan `satuan`
4. `opsi_tambahan` — add-on biaya (`persentase` atau `tetap`)
5. `pesanan` — transaksi utama, kode nota unik, nominal, dan status
6. `pesanan_opsi` — relasi many-to-many pesanan dengan opsi tambahan
7. `riwayat_status` — log perubahan status beserta petugas pengubah

</details>

---

## 5. Cara Menjalankan dengan Docker (Direkomendasikan)

<details>
<summary><strong>Klik untuk melihat langkah instalasi via Docker Compose</strong></summary>

### Prasyarat
- Docker & Docker Compose terinstal.

### Langkah Menjalankan
1. Salin file konfigurasi lingkungan:
   ```bash
   cp .env.example .env
   ```
2. Build dan jalankan seluruh container:
   ```bash
   docker compose up -d --build
   ```
3. Tunggu hingga container `bilas_db` berstatus *healthy* (otomatis mengimpor `schema.sql` dan `seed.sql` saat inisialisasi pertama). Cek status dengan:
   ```bash
   docker compose ps
   ```
4. Akses layanan:
   - **Aplikasi Web:** `http://localhost:8090`
   - **Halaman Lacak Publik:** `http://localhost:8090/lacak`
   - **phpMyAdmin:** `http://localhost:8091` (user: `bilas_user` / password: `bilas_secret`, atau `root` / `root_secret`)
   - **WhatsApp Gateway (GOWA):** `http://localhost:3000` (Basic Auth: `admin` / `bilas_wa_secret`)

> **Catatan Reset Database:** Jika ingin mengulang inisialisasi database dari awal, jalankan:
> ```bash
> docker compose down -v && docker compose up -d
> ```

</details>

---

## 6. Cara Menjalankan Manual Tanpa Docker

Bagian ini menjelaskan cara menjalankan **Bilas** secara langsung di komputer/server Anda (Linux, macOS, atau Windows dengan XAMPP/Laragon) **tanpa menggunakan Docker sama sekali**.

<details>
<summary><strong>Klik untuk melihat panduan lengkap instalasi manual (PHP, MySQL, Apache, .env)</strong></summary>

### A. Prasyarat Perangkat Lunak
1. **PHP 8.2 atau lebih baru** dengan ekstensi aktif:
   - `pdo_mysql`
   - `curl` (untuk pengiriman pesan WhatsApp)
   - `mbstring` & `json`
2. **MySQL 8.0** (atau MariaDB 10.6+ yang kompatibel dengan `CHECK` constraint & `utf8mb4_unicode_ci`).
3. **Web Server Apache 2.4+** dengan `mod_rewrite` aktif (atau paket **XAMPP / Laragon** di Windows).
4. *(Opsional)* **`qrencode`** di sistem operasi jika ingin fitur kirim gambar QR Code ke WhatsApp aktif (jika tidak dipasang, sistem otomatis mengirim pesan teks biasa).

---

### B. Persiapan Database MySQL Manual
1. Pastikan service MySQL sudah berjalan di komputer Anda.
2. Masuk ke MySQL CLI (atau gunakan phpMyAdmin / HeidiSQL / DBeaver):
   ```bash
   mysql -u root -p
   ```
3. Buat database dan user khusus (atau sesuaikan dengan user MySQL lokal Anda):
   ```sql
   CREATE DATABASE IF NOT EXISTS bilas_laundry
     CHARACTER SET utf8mb4
     COLLATE utf8mb4_unicode_ci;

   CREATE USER IF NOT EXISTS 'bilas_user'@'localhost' IDENTIFIED BY 'bilas_secret';
   GRANT ALL PRIVILEGES ON bilas_laundry.* TO 'bilas_user'@'localhost';
   FLUSH PRIVILEGES;
   ```
4. Impor skema tabel dan data awal:
   ```bash
   mysql -u bilas_user -p bilas_laundry < docker/database/schema.sql
   mysql -u bilas_user -p bilas_laundry < docker/database/seed.sql
   ```

---

### C. Konfigurasi File `.env` untuk Lingkungan Lokal (Non-Docker)
1. Salin `.env.example` menjadi `.env`:
   ```bash
   cp .env.example .env
   ```
2. Ubah pengaturan `DB_HOST` (dari `db` menjadi `127.0.0.1`) dan sesuaikan `WA_ENABLED`:
   ```env
   APP_NAME="Bilas"
   APP_ENV=local
   APP_URL=http://localhost:8090

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=bilas_laundry
   DB_USERNAME=bilas_user
   DB_PASSWORD=bilas_secret
   DB_ROOT_PASSWORD=root_secret

   # Ubah ke false jika belum menjalankan gateway WhatsApp lokal
   WA_ENABLED=false
   WA_API_URL=http://127.0.0.1:3000
   WA_BASIC_AUTH=admin:bilas_wa_secret
   ```
   > **Penting:** Pastikan PHP membaca variabel `.env` tersebut. Jika Anda menggunakan **Apache VirtualHost**, daftarkan variabelnya di konfigurasi VirtualHost menggunakan `SetEnv` atau pastikan `php.ini` / environment OS sudah memuatnya, karena aplikasi ini membaca konfigurasi lewat `getenv()` (tanpa library `vlucas/phpdotenv`).
   >
   > Contoh blok `SetEnv` di Apache VirtualHost (atau jalankan dengan mengekspor `.env` di shell Linux/macOS):
   > ```bash
   > set -a && source .env && set +a
   > ```

---

### D. Konfigurasi Web Server (Pilih Salah Satu)

#### Opsi 1 — Apache VirtualHost (Linux / macOS / XAMPP / Laragon)
Arahkan `DocumentRoot` ke folder **`public/`** (bukan root proyek!) dan aktifkan `AllowOverride All` agar `public/.htaccess` bekerja:

```apache
<VirtualHost *:8090>
    ServerName localhost
    DocumentRoot "/path/ke/bilas-app/public"

    <Directory "/path/ke/bilas-app/public">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    # Teruskan environment dari .env jika tidak diset di OS
    SetEnv APP_NAME "Bilas"
    SetEnv APP_URL "http://localhost:8090"
    SetEnv DB_HOST "127.0.0.1"
    SetEnv DB_PORT "3306"
    SetEnv DB_DATABASE "bilas_laundry"
    SetEnv DB_USERNAME "bilas_user"
    SetEnv DB_PASSWORD "bilas_secret"
    SetEnv WA_ENABLED "false"
</VirtualHost>
```
Pastikan port `8090` ditambahkan di `ports.conf` (`Listen 8090`) dan `mod_rewrite` sudah aktif (`sudo a2enmod rewrite && sudo systemctl restart apache2`).

#### Opsi 2 — Cara Cepat di Linux/macOS (PHP Built-in Server + Export `.env`)
Jika Anda hanya ingin menguji cepat di terminal tanpa mengonfigurasi Apache:
1. Muat variabel `.env` ke sesi terminal:
   ```bash
   set -a && source .env && set +a
   ```
2. Jalankan PHP server dari root proyek dengan router sederhana untuk meneruskan request non-file ke `public/index.php`:
   ```bash
   php -S localhost:8090 -t public -r '
     $path = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);
     if (is_file(__DIR__ . "/public" . $path)) { return false; }
     require __DIR__ . "/public/index.php";
   '
   ```
   *(Catatan: Untuk pemakaian harian di Windows/XAMPP/Laragon, gunakan **Opsi 1 / Apache** karena `public/.htaccess` langsung bekerja otomatis.)*

---

### E. (Opsional) Menjalankan `qrencode` & WhatsApp Gateway Manual Tanpa Docker
1. **Pasang `qrencode`:**
   - Ubuntu/Debian: `sudo apt install qrencode`
   - macOS (Homebrew): `brew install qrencode`
2. **Jalankan GOWA (Binary Standalone):**
   - Unduh binary rilis `go-whatsapp-web-multidevice` sesuai OS Anda dari repository resminya.
   - Jalankan dengan port `3000`:
     ```bash
     ./whatsapp rest --port=3000 --basic-auth="admin:bilas_wa_secret"
     ```
   - Ubah `WA_ENABLED=true` dan `WA_API_URL=http://127.0.0.1:3000` di `.env`.

</details>

---

## 7. Konfigurasi WhatsApp Gateway & QR Code

<details>
<summary><strong>Klik untuk melihat panduan menghubungkan WhatsApp & menggunakan QR Code</strong></summary>

1. **Menghubungkan WhatsApp (GOWA):**
   - Buka `http://localhost:3000` di browser.
   - Login dengan Basic Auth (`admin` / `bilas_wa_secret` sesuai `.env`).
   - Klik **Add device** → buat slot device baru → klik **Login / QR** pada device tersebut dan scan menggunakan WhatsApp di HP *(disarankan memakai nomor khusus toko/cadangan)*.
2. **Link QR Code untuk HP di Jaringan Lokal:**
   - Jika QR Code di-scan menggunakan HP pelanggan di jaringan Wi-Fi yang sama, ubah `APP_URL` di `.env` dari `http://localhost:8090` menjadi alamat IP lokal laptop/server Anda, misalnya:
     ```env
     APP_URL=http://192.168.1.10:8090
     ```
3. **Catatan Kamera Browser (`Scan QR`):**
   - Pada perangkat mobile melalui jaringan LAN, beberapa browser mewajibkan **HTTPS** (atau `localhost`) untuk mengizinkan akses kamera (`getUserMedia`). Jika diuji langsung di komputer yang sama, `http://localhost:8090/lacak` sudah mendukung akses kamera secara langsung.

</details>

---

## 8. Pengujian (Testing)

<details>
<summary><strong>Klik untuk melihat cara menjalankan pengujian terotomasi & test plan</strong></summary>

Dokumentasi lengkap skenario dan hasil pengujian tersedia di [`tests/test_plan.md`](tests/test_plan.md).

### Menjalankan Suite Pengujian Terotomasi (`tests/run_tests.php`)
- **Di host (Unit Test `U-01` s/d `U-11`):**
  ```bash
  php tests/run_tests.php
  ```
- **Di dalam container Docker (Unit Test + Integrasi Database PDO `DB-01` s/d `DB-05`):**
  ```bash
  docker exec -it bilas_app php tests/run_tests.php
  ```
  *(Seluruh data uji sementara yang dibuat oleh `DB-03` dan `DB-05` otomatis dihapus kembali setelah pengujian selesai.)*

</details>
