# PRD — Sistem gitcafe

> Dokumen kebutuhan produk untuk sistem informasi kafe **gitcafe**: apa yang sudah dibangun, aturan bisnis yang dipegang kode, batasan yang diketahui, dan arah pengembangan berikutnya.
>
> - **Konteks bisnis** (menu, harga, identitas visual, gaya bahasa) ada di [`docs/images/product.md`](images/product.md). Dokumen ini tidak mengulanginya, kecuali yang mempengaruhi perilaku sistem.
> - **Cara instalasi dan akun demo** ada di [`README.md`](../README.md).
> - Status per 21 Desember 2026: kafe belum beroperasi; sistem siap dipakai untuk demo dan uji coba.

---

## 1. Ringkasan

gitcafe adalah kafe bertema IT dan desain untuk mahasiswa Gen Z di sekitar ITENAS Bandung. Sistem ini mencakup seluruh alur operasional kafe:

| Area | Untuk siapa | Inti |
| --- | --- | --- |
| Halaman publik | Calon pelanggan | Menu, fasilitas, jam buka, program pelanggan, acara |
| Pesan dari meja | Pelanggan di kafe | Scan QR di meja, pesan dari HP, bayar QRIS |
| Kasir (POS) | Kasir | Keranjang, diskon, promo, stempel loyalitas, struk, konfirmasi bayar QRIS |
| Barista | Barista | Antrian pesanan dan resep |
| Absensi | Semua staf | Absen masuk/keluar, riwayat |
| Panel admin | Pemilik/manajer | Data master, promo, meja, acara, laporan |

### Tujuan produk

1. **Kasir cepat dan benar**: total, diskon, dan stempel dihitung sistem, bukan manual.
2. **Antrian kasir berkurang**: pelanggan bisa memesan dan membayar dari meja.
3. **Pemilik bisa memantau usaha**: penjualan dibandingkan dengan titik impas ±25 transaksi/hari dan target porsi pendapatan.
4. **Identitas gitcafe terasa di setiap layar**: istilah IT/desain, tema gelap, nama tema + nama asli menu.

### Bukan tujuan (saat ini)

- Integrasi ojek daring (GoFood, GrabFood, ShopeeFood).
- Manajemen stok bahan baku dan resep berbasis takaran.
- Aplikasi mobile native. Semua fitur berbasis web dan responsif.
- Multi-cabang.

---

## 2. Pengguna dan Hak Akses

Hak akses memakai **Spatie Laravel Permission** (role) dan middleware `role:` di `routes/web.php`. Setelah login, `/dashboard` mengarahkan pengguna sesuai role.

| Role | Halaman utama | Akses |
| --- | --- | --- |
| `admin` | `/admin/dashboard` | Semua modul admin: menu, karyawan, gaji, kehadiran, user, transaksi, promo, acara, QR meja, laporan |
| `kasir` | `/kasir` | POS, cari pelanggan, struk, konfirmasi pesanan meja (Lunas/Batal), absensi |
| `barista` | `/barista` | Antrian pesanan, mulai/selesai pesanan, resep, absensi |
| `staff` / `karyawan` | `/absensi` | Absensi dan riwayat sendiri, profil |
| Pelanggan (tanpa login) | `/`, `/daftar-menu`, `/meja/{id}` | Lihat menu, pesan dari meja lewat URL bertanda tangan |

Catatan:

- Pendaftaran (`/register`) terbuka untuk umum dan selalu memberi role `staff`. Role lain hanya bisa diberikan admin lewat Kelola User.
- Tabel `users` masih punya kolom `role` (enum) peninggalan lama, di samping role Spatie. **Role Spatie yang menentukan akses**; kolom `role` hanya untuk tampilan. Lihat §9.

---

## 3. Fitur yang Sudah Ada

### 3.1 Halaman publik

- `/`: hero, status **buka/tutup** dihitung dari jam WIB (10.00–23.00), menu per kategori, fasilitas, program pelanggan, 3 acara mendatang.
- `/daftar-menu`: katalog menu lengkap. Nama tema selalu tampil bersama nama aslinya.
- Tema gelap (default) dan terang.

### 3.2 Pesan dari meja (QR + QRIS)

**Alur:**

```text
Admin cetak QR meja ──▶ Pelanggan scan ──▶ Katalog di HP ──▶ Checkout (nama)
        │                                                        │
        ▼                                                        ▼
  QR = URL bertanda tangan                          Transaksi status "bayar"
  /meja/{id}?signature=...                          Halaman QRIS + total
                                                                 │
                         Kasir cocokkan mutasi QRIS ◀────────────┘
                              │              │
                           [Lunas]        [Batal]
                              │              │
                     status "antri"     status "batal"
                     (atau "selesai" bila isinya hanya layanan/photobooth)
                              │
                     Antrian barista ──▶ diantar ke meja
```

- **Admin → QR Meja** (`/admin/meja-qr`): tambah meja dengan nama bebas ("Meja 11", "Teras A"), hapus meja, cetak QR per meja atau semua (kertas A6, satu meja per halaman).
- **Katalog pelanggan** (`/meja/{id}`): gaya e-commerce. Grid kartu bergambar, chip kategori yang menempel di atas, banner promo, bilah keranjang di bawah. Keranjang disimpan di `sessionStorage`, jadi tidak hilang kalau validasi gagal.
- **Halaman status** (`/pesanan/{kode}`): menampilkan QRIS kafe (`public/images/qris.png`), total yang harus dibayar, rincian, dan status. Halaman memuat ulang sendiri tiap 10 detik selama pesanan belum selesai.
- **Kasir**: panel "Pesanan meja menunggu bayar QRIS" dengan tombol **Lunas** dan **Batal**.
- **Barista**: kartu pesanan menampilkan nama meja.
- Transaksi menyimpan **nama meja** (bukan ID), jadi riwayat tetap utuh walau mejanya dihapus.

File utama: `PesanMejaController`, `Meja`, `resources/views/pesan-meja/*`, `tests/Feature/PesanMejaTest.php`.

### 3.3 Kasir (POS)

- Keranjang di session server, menu per kategori.
- Opsi checkout: nama pelanggan, no. HP (untuk stempel), diskon mahasiswa (KTM dicek manual), tukar 9 stempel.
- Pratinjau total real-time (`POST /kasir/hitung`) memakai logika yang sama dengan checkout.
- Struk bergaya terminal, siap cetak (`/kasir/struk/{id}`).
- Transaksi kasir tercatat `metode_bayar = tunai`.

### 3.4 Barista

- Daftar pesanan `antri` dan `proses`, urut dari yang terlama.
- Mulai pesanan (`antri → proses`) mencatat barista dan waktu mulai, lalu menampilkan resep tiap menu.
- Selesaikan pesanan (`proses → selesai`).
- Item kategori `layanan` (photobooth) tidak tampil di antrian barista.

### 3.5 Absensi staf

- Absen masuk dan keluar sekali per hari, status `hadir`.
- Riwayat absensi pribadi (paginasi 15).
- Admin mengelola kehadiran semua karyawan (status: `hadir`, `tidak_hadir`, `izin`, `sakit`).

### 3.6 Panel admin

| Modul | Rute | Catatan |
| --- | --- | --- |
| Dashboard | `/admin/dashboard` | Statistik, grafik penjualan, grafik 5 menu paling laku (nama tema saja) |
| Menu | `/menu` | CRUD, gambar, nama tema + nama asli, deskripsi, resep, kategori |
| Karyawan | `/karyawan` | CRUD, posisi, status aktif |
| Gaji | `/gaji` | Gaji pokok per posisi |
| Kehadiran | `/kehadiran` | CRUD kehadiran semua karyawan |
| User | `/users` | Akun dan role |
| Transaksi | `/transaksi` | Daftar, detail, edit, hapus |
| Promo | `/promo` | Tambah, atur, hapus promo (lihat §4.2) |
| Acara | `/acara` | Ngoding bareng / design critique night, tiap Jumat malam |
| QR Meja | `/admin/meja-qr` | Kelola meja dan cetak QR |
| Laporan | `/laporan` | Porsi pendapatan vs target, transaksi per hari vs titik impas |

### 3.7 Antarmuka umum

- **Konfirmasi dan notifikasi** memakai SweetAlert2 (dipasang lewat npm, `resources/js/swal.js`):
  - Form dengan `data-confirm="..."` otomatis meminta konfirmasi (opsional `data-confirm-title`, `data-confirm-button`).
  - `session('success')` / `session('error')` otomatis tampil sebagai toast lewat `#flash` di layout. Controller cukup `->with('success', '...')`.
- **Responsif**: semua halaman dicek tidak meluap di lebar 360px. Tabel lebar digulir di dalam kartunya sendiri.
- **Dark mode** berbasis kelas `.dark` di `<html>`. Setiap kelas terang (`bg-white`, `text-gray-700`, ...) harus punya pasangan `dark:`.

---

## 4. Aturan Bisnis

### 4.1 Perhitungan total (`Transaksi::hitung`)

Satu fungsi dipakai untuk pratinjau kasir, checkout kasir, dan pesanan meja. Urutannya:

1. **Subtotal** = Σ harga × jumlah.
2. **Item gratis** dipotong dulu:
   - **Beli X gratis Y** dari promo aktif: tiap 1 menu X memberi 1 menu Y gratis, selama Y ada di pesanan. Kalau X = Y, artinya beli 1 gratis 1 (dari 2 porsi, 1 gratis).
   - **Tukar stempel**: 1 minuman termahal gratis. Harus ada minuman di keranjang dan pelanggan punya ≥ 9 stempel.
3. **Satu diskon persen**, yang **potongan rupiahnya terbesar**, dihitung dari nilai setelah item gratis:
   - Diskon mahasiswa 10% atas semua menu.
   - Promo X% atas semua menu, atau hanya menu yang dipilih di promo.
   - Tidak pernah ditumpuk.
4. **Stempel didapat** = jumlah minuman + paket (tiap paket berisi tepat satu minuman), dikurangi 1 bila menukar stempel.

**Harga selalu diambil dari database** saat checkout, tidak pernah dari browser.

Semua kasus di atas dites di `tests/Feature/HitungTransaksiTest.php`. **Setiap perubahan aturan harga wajib disertai test.**

### 4.2 Promo

- Field: `nama`, `persen` (0–100), `menu_diskon` (array slug; kosong = semua menu), `beli_slug` + `gratis_slug` (opsional, harus berpasangan), `mulai`, `selesai`.
- Promo tanpa diskon dan tanpa beli-gratis ditolak.
- **Promo aktif** = tanggal hari ini (WIB) di antara `mulai` dan `selesai`. Kalau ada beberapa yang aktif, dipakai yang `persen`-nya terbesar (`Promo::aktif`). Lihat batasan di §9.
- Promo bawaan **v1.0 Release**: 30% semua menu + beli Paket Deploy gratis Photobooth. Belum dijadwalkan; atur tanggalnya di admin.
- Menghapus promo tidak mengubah riwayat, karena transaksi menyimpan teks diskonnya sendiri (`diskon_jenis`).

### 4.3 Status transaksi

```text
                ┌──────── kasir ────────┐
 pesanan meja → bayar ──Lunas──▶ antri ──▶ proses ──▶ selesai
                  │                ▲  (barista)  (barista)
                  └──Batal──▶ batal│
 checkout kasir ───────────────────┘  (atau langsung "selesai" bila isinya hanya layanan)
```

- `bayar` dan `batal` **tidak dihitung** di laporan maupun statistik kasir (scope `Transaksi::terbayar()`).
- Pendapatan dihitung dari transaksi `selesai`.

### 4.4 Loyalitas "commit history"

- Pelanggan dikenali dari **no. HP** yang dinormalisasi (`Pelanggan::normalisasiNoHp`).
- 9 stempel = 1 minuman gratis (`Pelanggan::STEMPEL_PER_REWARD`).
- Saat ini hanya lewat kasir; pesanan meja belum meminta no. HP.

### 4.5 Konvensi data

- **Uang**: integer rupiah, tampil `Rp18.000` lewat helper `rupiah()` (`app/helpers.php`).
- **Waktu**: Asia/Jakarta (WIB) untuk jam buka, promo, dan laporan.
- **Menu**: `slug` adalah identitas stabil (dipakai promo dan keranjang); jangan diganti setelah dipakai promo.
- **Kode transaksi**: `TRX` + `YYYYMMDD` + nomor urut 3 digit per hari.

---

## 5. Model Data

| Tabel | Kolom penting | Relasi / catatan |
| --- | --- | --- |
| `users` | name, email, password, role (lama) | Role Spatie di `model_has_roles` |
| `karyawan` | user_id, nama, umur, jenis_kelamin, alamat, posisi, gaji, status | `user_id` → users |
| `gaji` | posisi, gaji_pokok, is_active | Gaji default per posisi |
| `kehadirans` | karyawan_id, tanggal, jam_masuk, jam_keluar, status_kehadiran, keterangan | → karyawan |
| `menus` | slug, nama, nama_asli, kategori, harga, gambar, deskripsi, resep | Kategori di `Menu::KATEGORI` |
| `transaksis` | kode_transaksi, tanggal_transaksi, pesanan (JSON), subtotal, diskon_jenis, diskon_persen, diskon_nominal, total_transaksi, nama_pelanggan, meja, metode_bayar, pelanggan_id, stempel_didapat, stempel_ditukar, status, barista_id, started_at, completed_at | `pesanan` menyimpan salinan nama, harga, kategori, jumlah, gratis per item |
| `pelanggans` | no_hp (unik), nama, stempel | → transaksis |
| `promos` | kode, nama, persen, menu_diskon (JSON), beli_slug, gratis_slug, mulai, selesai | |
| `mejas` | nama (unik) | Dirujuk lewat URL QR bertanda tangan |
| `acaras` | jenis, judul, mulai, deskripsi | |

`transaksis.pesanan` sengaja menyimpan **salinan** data menu saat transaksi, supaya laporan dan struk lama tidak berubah ketika harga atau nama menu diubah.

---

## 6. Arsitektur Teknis

| Lapisan | Teknologi |
| --- | --- |
| Backend | Laravel 12, PHP 8.2+ |
| Database | MySQL (produksi/dev), SQLite in-memory (test) |
| Frontend | Blade, Tailwind CSS 3.4, Alpine.js, Vite |
| Grafik | Chart.js (CDN, halaman admin) |
| QR | `chillerlan/php-qrcode` (SVG) |
| Dialog | SweetAlert2 (npm) |
| Akses | `spatie/laravel-permission` |
| Test | Pest |

> **Catatan:** `product.md` §10 menyebut JavaScript/React dengan backend–frontend terpisah. Itu ketentuan awal sebelum proyek ini (fork dari aplikasi Laravel "warkovel") dipilih. **Kode yang berjalan adalah Laravel monolit**; ikuti konvensi di dokumen ini untuk pengembangan lanjutan.

### Struktur penting

```text
app/
  Http/Controllers/     satu controller per modul (KasirController, PesanMejaController, PromoController, ...)
  Models/Transaksi.php  aturan harga (hitung), status setelah bayar, scope terbayar
  helpers.php           rupiah()
config/                 bawaan Laravel
database/migrations/    skema; migrasi 2026_12_* = fitur gitcafe
database/seeders/       role, menu (product.md §5), akun demo, transaksi contoh
resources/
  css/app.css           token warna gitcafe (terang/gelap), gaya SweetAlert
  js/swal.js            data-confirm + toast flash
  views/layouts/        app, admin, guest (#flash ada di sini)
  views/partials/       head-brand, header/footer publik, menu-ikon
  views/pesan-meja/     katalog pelanggan, status, QR admin, cetak
tests/Feature/          test per modul
```

### Konvensi untuk kode baru

1. **Aturan harga hanya di `Transaksi::hitung`.** Jangan menghitung diskon di controller atau JavaScript.
2. **Konfirmasi hapus/aksi berbahaya**: tambahkan `data-confirm` pada `<form>`. Jangan pakai `confirm()` atau `onclick` berisi data.
3. **Jangan sisipkan data ke JavaScript inline atau opsi `title`/`html` SweetAlert.** Pakai atribut `data-*`, `@json`, atau `titleText`.
4. **Pesan sukses/gagal**: `redirect()->with('success'|'error', ...)`. Jangan membuat banner sendiri.
5. **Dark mode**: setiap `bg-white` / `text-gray-*` / `border-gray-*` wajib punya pasangan `dark:`.
6. **Responsif**: cek di lebar 360px. Tabel dibungkus `overflow-x-auto`; baris judul + tombol pakai `flex-wrap`.
7. **Penyederhanaan yang punya batas** ditandai komentar `ponytail:` berisi batas dan jalan upgrade-nya.
8. **Bahasa UI**: Indonesia santai; istilah teknis boleh Inggris. Menu selalu dengan nama aslinya, kecuali di label grafik yang sempit.
9. **Ikon**: SVG inline (gaya Lucide), bukan emoji.
10. **Setiap logika bercabang, uang, atau keamanan** disertai test di `tests/Feature`.

---

## 7. Keamanan

| Ancaman | Penanganan |
| --- | --- |
| Pelanggan mengarang nomor meja / membuka pesanan orang lain | URL meja dan status pesanan memakai **signed URL** (`middleware('signed')`) |
| Spam pesanan meja | `throttle:10,1` pada `POST /meja/{id}` |
| Manipulasi harga dari browser | Harga diambil ulang dari tabel `menus` saat checkout |
| Pesanan belum dibayar diproses | Pesanan meja masuk barista hanya setelah kasir menekan **Lunas** |
| XSS lewat nama meja/promo/karyawan | Escape Blade, `data-*` untuk konfirmasi, `titleText` untuk SweetAlert |
| Akses modul oleh role yang salah | Middleware `role:` per grup route, dites untuk modul baru |
| CSRF | Token Laravel di semua form POST |

**Penting saat deploy:** QR meja bergantung pada `APP_KEY` dan `APP_URL`. Mengganti `APP_KEY` membatalkan semua QR yang tercetak. Cetak QR dari alamat publik, bukan localhost.

---

## 8. Kebutuhan Non-Fungsional

- **Kinerja**: dirancang untuk satu kafe (±24 kursi, ±25–100 transaksi/hari). Laporan dihitung di PHP dari semua transaksi dalam periode.
- **Ketersediaan**: aplikasi web tunggal; kasir butuh koneksi ke server.
- **Aksesibilitas**: label pada tombol ikon (`aria-label`), fokus terlihat, kontras warna aksen terang sudah disesuaikan ke WCAG AA (`--gc-accent` #9C5517).
- **Lokalisasi**: Bahasa Indonesia, WIB, Rupiah.

---

## 9. Batasan dan Utang Teknis yang Diketahui

Diurutkan dari yang paling berisiko.

| # | Batasan | Dampak | Saran perbaikan |
| --- | --- | --- | --- |
| 1 | **Kode transaksi** = "nomor terakhir hari ini + 1" (`Transaksi::generateKodeTransaksi`), tanpa kunci | Dua pesanan yang masuk bersamaan (kasir + meja) bisa mendapat kode sama; salah satunya gagal karena kolom unik | Buat kode di dalam transaksi DB dengan `lockForUpdate`, atau tabel penghitung harian, atau coba ulang saat bentrok |
| 2 | **Konfirmasi QRIS manual** | Kasir harus mencocokkan mutasi; rawan salah cocok saat ramai | QRIS dinamis lewat payment gateway (Midtrans/Xendit) dengan webhook; status `bayar → antri` otomatis |
| 3 | **Panel kasir tidak memperbarui diri** | Pesanan meja baru baru terlihat setelah halaman dimuat ulang | Polling 10–15 detik atau broadcasting (Laravel Reverb) |
| 4 | **Halaman status pelanggan** memuat ulang penuh tiap 10 detik | Boros kuota, berkedip | Polling JSON ringan atau broadcasting |
| 5 | **Pendaftaran terbuka** memberi role `staff` | Siapa pun bisa membuat akun dan mengisi absensi | Tutup `/register`, atau undangan dari admin, atau persetujuan admin |
| 6 | **Kolom `users.role` ganda** dengan role Spatie | Bisa tidak sinkron | Hapus kolom lama setelah semua tampilan memakai `getRoleNames()` |
| 7 | **Hanya satu promo yang dipakai** (`persen` terbesar) | Promo beli-gratis tanpa persen kalah dari promo persen yang aktif bersamaan | Terapkan semua promo aktif: gabungkan item gratis, pilih diskon persen terbesar |
| 8 | **Loyalitas tidak ada di pesanan meja** | Pelanggan meja tidak mendapat stempel | Kolom no. HP opsional di checkout meja; stempel diberikan saat Lunas |
| 9 | **Laporan dihitung di PHP** | Lambat bila satu periode berisi puluhan ribu transaksi | Agregasi SQL atau tabel ringkasan harian |
| 10 | **Meja tidak bisa diganti nama** | Harus hapus dan buat ulang (QR baru) | Aksi edit nama; QR tetap karena berbasis ID |
| 11 | **Paginasi buatan sendiri** di beberapa halaman admin (menu, karyawan) | Tampilan tidak seragam, perbaikan harus di banyak tempat | Ganti dengan `$paginator->links('vendor.pagination.custom')` |
| 12 | **README bagian "Aturan diskon"** masih menyebut photobooth gratis sebagai aturan kode | Membingungkan pengembang baru | Perbarui mengikuti §4.1 dokumen ini |

---

## 10. Roadmap Pengembangan

### Prioritas tinggi (sebelum kafe beroperasi)

1. **Perbaiki pembuatan kode transaksi** (§9 #1). Wajib sebelum pesanan meja dipakai ramai.
2. **Notifikasi pesanan meja di kasir** tanpa muat ulang, plus bunyi notifikasi (§9 #3).
3. **Tutup atau batasi pendaftaran umum** (§9 #5).
4. **Ganti nama meja** dari admin (§9 #10).
5. **Perbarui README** sesuai aturan diskon terbaru (§9 #12).

### Prioritas menengah

6. **Payment gateway QRIS dinamis** dengan webhook (§9 #2). Butuh akun merchant dan server yang bisa diakses publik.
7. **Stempel loyalitas untuk pesanan meja** (§9 #8).
8. **Catatan per item** di pesanan meja ("less sugar", "tanpa es").
9. **Status menu habis** (toggle tersedia/tidak) agar tidak bisa dipesan dari meja maupun kasir.
10. **Ekspor laporan** ke Excel/PDF.
11. **Lupa password** untuk staf.

### Prioritas rendah / ide

12. Beberapa promo aktif sekaligus (§9 #7).
13. Stok bahan baku sederhana (biji kopi, susu, kertas photobooth) dengan peringatan menipis.
14. Booking meja untuk acara Jumat malam.
15. Integrasi pesanan ojek daring.
16. Galeri photobooth untuk repost Instagram.

---

## 11. Pengujian

- Jalankan: `php artisan test` (SQLite in-memory, tidak menyentuh MySQL).
- Cakupan saat ini (61 test): perhitungan harga dan promo, checkout kasir, stempel, pesan dari meja (alur, tanda tangan URL, hak akses, kelola meja, cetak), promo admin, acara, laporan, menu publik, autentikasi, profil.
- **Aturan untuk fitur baru:** minimal satu test yang gagal bila logikanya rusak. Untuk fitur yang menyentuh uang atau hak akses, test kasus ditolak juga (role salah, input tidak valid).
- Cek tampilan: lebar 360px, mode gelap dan terang.

---

## 12. Pertanyaan Terbuka

- Penyedia payment gateway dan biaya per transaksi yang bisa diterima.
- Apakah kasir perlu tetap bisa menerima pembayaran tunai untuk pesanan meja (saat ini: bayar di kasir lalu kasir menekan Lunas)?
- Kebijakan pesanan meja yang tidak dibayar: dibatalkan otomatis setelah berapa menit?
- Hal yang belum ditentukan di `product.md` §11: logo final, lokasi, akun media sosial, validasi harga, cek merek "gitcafe" ke DJKI.
