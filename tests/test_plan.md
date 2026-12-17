# Rencana & Hasil Pengujian — Bilas (Sistem Pengelolaan Laundry)

- **Tanggal Uji:** 17 Desember 2026
- **Lingkungan Uji:** Docker Compose (`php:8.2-apache` + `qrencode`, `mysql:8.0`, `phpmyadmin:latest`, `aldinokemal2104/go-whatsapp-web-multidevice:latest`)
- **Port Layanan:** Aplikasi `8090`, phpMyAdmin `8091`, MySQL `3308`, WhatsApp Gateway `3000`
- **Tujuan:** Memastikan instalasi container, fitur inti, validasi input, integrasi komponen (OOP–PDO, WhatsApp Gateway, QR Code), dan hak akses aktor berjalan sesuai spesifikasi.

## A. Uji Instalasi & Lingkungan Docker

| ID | Skenario Uji | Langkah Eksekusi | Hasil yang Diharapkan | Status | Catatan / Bukti |
| :--- | :--- | :--- | :--- | :--- | :--- |
| D-01 | Build & jalankan container | Salin `.env.example` ke `.env`, jalankan `docker compose up -d --build` | Container `bilas_app`, `bilas_db` (*healthy*), `bilas_pma`, dan `bilas_wa` aktif tanpa error | `[ ] Lulus / [ ] Gagal` | Lampirkan output `docker compose ps` |
| D-02 | Inisialisasi otomatis database | Buka `http://localhost:8091` (phpMyAdmin), login `bilas_user` / `bilas_secret` | Database `bilas_laundry` berisi 7 tabel dan data awal dari `docker/database/seed.sql` | `[ ] Lulus / [ ] Gagal` | Screenshot daftar tabel |
| D-03 | Proteksi akses folder `src/` | Akses `http://localhost:8090/src/Config/Database.php` | Mengembalikan 404 (tidak dapat diakses karena `DocumentRoot` di `public/`) | `[ ] Lulus / [ ] Gagal` | — |
| D-04 | Persistensi data volume | Tambah 1 pelanggan, jalankan `docker compose restart`, cek ulang data | Data pelanggan baru dan sesi WA (`bilas_wa_storages`) tetap tersimpan | `[ ] Lulus / [ ] Gagal` | — |

## B. Uji Autentikasi & Hak Akses (RBAC)

| ID | Skenario Uji | Input / Aksi | Hasil yang Diharapkan | Status | Catatan |
| :--- | :--- | :--- | :--- | :--- | :--- |
| A-01 | Login Admin valid | `admin@bilas.local` / `password` | Redirect ke `/dashboard`, label peran `Admin Laundry`, seluruh menu tampil | `[ ] Lulus / [ ] Gagal` | — |
| A-02 | Login Petugas valid | `petugas@bilas.local` / `password` | Redirect ke `/dashboard`, label peran `Petugas Operasional` | `[ ] Lulus / [ ] Gagal` | — |
| A-03 | Login password salah | `admin@bilas.local` / `salah123` | Tetap di `/login` dengan pesan error *"Email atau kata sandi tidak sesuai."* | `[ ] Lulus / [ ] Gagal` | — |
| A-04 | Otorisasi Petugas hapus layanan | Akses/POST langsung ke `/layanan/1/hapus` sebagai Petugas | Ditolak dengan HTTP 403 (*Akses ditolak*) | `[x] Lulus` | Terverifikasi di `U-08` (`AbstractUser::hasPermission()`) |
| A-05 | Akses halaman internal tanpa login | Buka `/dashboard` tanpa sesi | Redirect ke `/login` dengan pesan wajib masuk | `[ ] Lulus / [ ] Gagal` | — |

## C. Uji Fitur Inti, UI, & Integrasi Komponen

| ID | Skenario Uji | Input / Aksi | Hasil yang Diharapkan | Status | Catatan |
| :--- | :--- | :--- | :--- | :--- | :--- |
| F-01 | Tambah & cari pelanggan | Tambah `"Andi Wijaya"`, `081200001111`, lalu cari `"Andi"` | Data tersimpan dan muncul pada hasil pencarian | `[ ] Lulus / [ ] Gagal` | — |
| F-02 | Ubah data pelanggan | Edit alamat `"Andi Wijaya"` | Perubahan tersimpan dan tampil pada tabel | `[ ] Lulus / [ ] Gagal` | — |
| F-03 | CRUD layanan baru | Tambah layanan `STN-SLM` (`Selimut Tebal`, satuan, Rp 18.000, 48 jam) | Layanan tampil di katalog dengan badge `Satuan` | `[ ] Lulus / [ ] Gagal` | — |
| F-04 | Hapus pelanggan bertransaksi | Hapus `Budi Santoso` (memiliki pesanan di `seed.sql`) | Gagal dengan pesan aman karena constraint `FOREIGN KEY (RESTRICT)` | `[ ] Lulus / [ ] Gagal` | — |
| F-05 | Hitung biaya Kiloan + Express | Pilih `Cuci Kering Setrika` (Rp 7.000/kg), berat `4.5 kg`, opsi `Express (+25%)` | Dasar `Rp 31.500`, tambahan `Rp 7.875`, total **`Rp 39.375`** | `[x] Lulus` | Terverifikasi di `U-01` (`KiloanPricing`) |
| F-06 | Hitung biaya Kiloan < 1 kg | Pilih `Cuci Kering Setrika` (Rp 7.000/kg), berat `0.6 kg` | Dibulatkan minimum `1 kg`, total **`Rp 7.000`** | `[x] Lulus` | Terverifikasi di `U-02` (minimum 1 kg) |
| F-07 | Hitung biaya Satuan + Add-on | Pilih `Bed Cover Besar` (Rp 25.000/pcs), `2 pcs`, `Pewangi Premium (+Rp 5.000)` | Dasar `Rp 50.000`, tambahan `Rp 5.000`, total **`Rp 55.000`** | `[x] Lulus` | Terverifikasi di `U-03` (`SatuanPricing`) |
| F-08 | Transisi status berurutan | Buka pesanan `diterima` → klik *Pindahkan ke Dicuci* → *Disetrika* | Status berubah sesuai urutan & riwayat tercatat di tabel `riwayat_status` | `[ ] Lulus / [ ] Gagal` | — |
| F-09 | Pelacakan publik pelanggan | Buka `/lacak?kode=BLS-20261217-001` tanpa login | Detail nota, nominal, badge status, dan timeline progres tampil | `[ ] Lulus / [ ] Gagal` | — |
| F-10 | Sidebar sticky & collapsible | Scroll halaman panjang, lalu klik tombol toggle sidebar | Sidebar tidak ikut terscroll, menyusut ke mode ikon, dan status tersimpan di `localStorage` | `[ ] Lulus / [ ] Gagal` | — |
| F-11 | Tambah pelanggan dari form pesanan | Klik `+ Pelanggan Baru` di `/pesanan/tambah` → simpan pelanggan baru | Otomatis kembali ke `/pesanan/tambah?pelanggan_id={id}`, pelanggan terpilih & draft pesanan pulih | `[ ] Lulus / [ ] Gagal` | — |
| F-12 | Penomoran kode nota unik | Simpan pesanan baru pada tanggal yang sudah memiliki seed | Nomor urut memakai `MAX + 1` (mis. `BLS-20261217-006`) tanpa bentrok duplikat | `[ ] Lulus / [ ] Gagal` | — |
| F-13 | Notifikasi WA saat pesanan dibuat | Simpan pesanan baru dengan nomor WA aktif (device `bilas_wa` terhubung) | Pelanggan menerima gambar QR Code + caption rincian nota di WhatsApp | `[ ] Lulus / [ ] Gagal` | — |
| F-14 | Notifikasi WA saat Siap Diambil | Pindahkan status pesanan ke `Siap Diambil` | Pelanggan menerima gambar QR Code + caption status Siap Diambil & link lacak | `[ ] Lulus / [ ] Gagal` | — |
| F-15 | Cetak & unduh QR di detail pesanan | Buka `/pesanan/{id}`, klik **Unduh PNG** dan **Cetak QR** | File `QR-<kode_nota>.png` terunduh dan tampilan cetak hanya menampilkan nota & QR | `[ ] Lulus / [ ] Gagal` | — |
| F-16 | Scan QR pelanggan → auto-redirect admin | Buka admin di satu tab, lalu scan QR di `/lacak` dari perangkat/tab lain | Halaman pelanggan tetap di `/lacak`, sedangkan browser admin otomatis pindah ke `/pesanan/{id}` | `[ ] Lulus / [ ] Gagal` | — |

## D. Uji Validasi Input & Keamanan Dasar

| ID | Skenario Uji | Input / Aksi | Hasil yang Diharapkan | Status | Catatan |
| :--- | :--- | :--- | :--- | :--- | :--- |
| V-01 | Kuantitas ≤ 0 | Submit pesanan dengan `kuantitas = 0` atau `-2` | Ditolak validasi browser/server dengan pesan error jelas | `[x] Lulus` | Terverifikasi di `U-06` (`Pesanan::assertValidKuantitas`) |
| V-02 | Kode layanan duplikat | Tambah layanan dengan kode `KLN-CKS` yang sudah ada | Ditolak dengan pesan *"Kode layanan sudah digunakan."* | `[ ] Lulus / [ ] Gagal` | — |
| V-03 | Lompat status ilegal | POST manual `status_baru=selesai` pada pesanan `diterima` | Ditolak `Pesanan::isValidTransition()` | `[x] Lulus` | Terverifikasi di `U-07` |
| V-04 | Kode nota tidak ditemukan | Buka `/lacak?kode=BLS-99999999-999` | Tampil pesan error *"Kode nota tidak ditemukan."* | `[ ] Lulus / [ ] Gagal` | — |
| V-05 | SQL Injection pada pencarian | Cari `' OR '1'='1` di kolom pencarian pelanggan/pesanan | Tidak membocorkan semua data (aman karena PDO Prepared Statements) | `[ ] Lulus / [ ] Gagal` | — |
| V-06 | CSRF token tidak valid | Ubah nilai `_csrf` pada DevTools lalu submit form | Ditolak dengan HTTP 419 | `[ ] Lulus / [ ] Gagal` | — |
| V-07 | Graceful fallback WhatsApp | Matikan `bilas_wa` lalu simpan pesanan baru | Pesanan tetap tersimpan ke database dengan pesan info WA belum terkirim | `[ ] Lulus / [ ] Gagal` | — |

## E. Hasil Eksekusi Uji Terotomasi (`tests/run_tests.php`)

Perintah eksekusi di host (unit & komponen):
```bash
php tests/run_tests.php
```
Perintah eksekusi penuh di dalam container (termasuk integrasi PDO/MySQL):
```bash
docker exec -it bilas_app php tests/run_tests.php
```

**Hasil Eksekusi Terakhir (Host CLI — 17 Desember 2026):**
- `U-01` KiloanPricing 4.5 kg + Express (+25%) → **PASS**
- `U-02` KiloanPricing pembulatan minimum 1 kg → **PASS**
- `U-03` SatuanPricing 2 pcs + Pewangi Premium → **PASS**
- `U-04` SatuanPricing pembulatan ke atas (`1.3` → `2` pcs) → **PASS**
- `U-05` PricingFactory pemilihan strategy & validasi tipe → **PASS**
- `U-06` Validasi kuantitas & entitas `Layanan` → **PASS**
- `U-07` Transisi status linear & penolakan lompat status → **PASS**
- `U-08` RBAC hak akses `Admin`, `Petugas`, `Pelanggan` → **PASS**
- `U-09` `WhatsAppService::normalizeJid()` format nomor Indonesia → **PASS**
- `DB-01..DB-03` Integrasi PDO/MySQL → **SKIPPED** (karena host `db` berada di jaringan internal Docker; jalankan via `docker exec -it bilas_app php tests/run_tests.php` untuk mengeksekusinya).

**Ringkasan Otomatis:** `9 Lulus, 0 Gagal, 3 Dilewati`.

| V-07 | Graceful fallback WhatsApp | Matikan `bilas_wa` lalu simpan pesanan baru | Pesanan tetap tersimpan ke database dengan pesan info WA belum terkirim | `[ ] Lulus / [ ] Gagal` | — |

## E. Hasil Eksekusi Uji Terotomasi (`tests/run_tests.php`)

Perintah eksekusi di host (unit & komponen):
```bash
php tests/run_tests.php
```
Perintah eksekusi penuh di dalam container (termasuk integrasi PDO/MySQL):
```bash
docker exec -it bilas_app php tests/run_tests.php
```

**Hasil Eksekusi Terakhir (Host CLI — 17 Desember 2026):**
- `U-01` KiloanPricing 4.5 kg + Express (+25%) → **PASS**
- `U-02` KiloanPricing pembulatan minimum 1 kg → **PASS**
- `U-03` SatuanPricing 2 pcs + Pewangi Premium → **PASS**
- `U-04` SatuanPricing pembulatan ke atas (`1.3` → `2` pcs) → **PASS**
- `U-05` PricingFactory pemilihan strategy & validasi tipe → **PASS**
- `U-06` Validasi kuantitas & entitas `Layanan` → **PASS**
- `U-07` Transisi status linear & penolakan lompat status → **PASS**
- `U-08` RBAC hak akses `Admin`, `Petugas`, `Pelanggan` → **PASS**
- `U-09` `WhatsAppService::normalizeJid()` format nomor Indonesia → **PASS**
- `DB-01..DB-03` Integrasi PDO/MySQL → **SKIPPED** (karena host `db` berada di jaringan internal Docker; jalankan via `docker exec -it bilas_app php tests/run_tests.php` untuk mengeksekusinya).

**Ringkasan Otomatis:** `9 Lulus, 0 Gagal, 3 Dilewati`.