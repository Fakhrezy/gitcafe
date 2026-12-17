# task.md — Pengembangan gitcafe

Sumber: `docs/images/product.md`. Titik awal: hasil fork aplikasi kafe Laravel (warkovel) yang sudah ada di repo ini.

Status kode sekarang: Laravel 12 + Blade + Tailwind + MySQL, role `admin`/`kasir`/`barista`/`karyawan` (Spatie Permission). Fitur yang sudah ada: CRUD menu, karyawan, user, gaji, kehadiran (absensi), transaksi; dashboard kasir (keranjang, checkout); dashboard barista (antrian pesanan); halaman `/antrian`.

---

## 0. Keputusan yang harus diambil dulu (blocker)

- [x] **Stack:** tetap Laravel (pilihan A). Menyimpang dari §10 (JS/Express + React) atas keputusan tim.
- [ ] **Logo final** (§8, §11). Sementara dipakai kandidat **Bezier Branch** di `resources/views/components/application-logo.blade.php` + `public/favicon.svg`; ganti dua file itu bila logo final beda.
- [ ] **Harga** (§11). Sementara dipakai harga §5 apa adanya (di `MenuSeeder`); bisa diubah dari halaman admin menu.
- [x] **Aturan tumpuk diskon:** tidak ditumpuk, pakai diskon terbesar. **Identitas pelanggan:** nomor HP.

---

## Fase 1 — Rebranding & fondasi

- [x] Ganti nama tampilan jadi `gitcafe` huruf kecil di semua tempat (§1). Sudah: `.env`, `.env.example`, wordmark `<x-wordmark>`.
- [x] Buat wordmark: `git` warna `--color-text`, `cafe` warna `--color-accent`, Space Grotesk 700, letter-spacing -0.035em.
- [x] Pasang token warna §8 di `tailwind.config.js` (bg, surface, text, muted, accent, code, accent-dark) + varian tema terang. Token `gc-*` ada di `resources/css/app.css`; palet `gray`/`blue`/`indigo` Tailwind dipetakan ulang ke dark roast + caramel supaya semua view lama ikut bertema. Aksen tema terang digelapkan ke `#9C5517` (spec `#B4651E` hanya 3,7:1 di atas krem, gagal WCAG AA).
- [x] Jadikan dark mode default; sediakan toggle ke tema terang.
- [x] Muat font Space Grotesk (500, 700) dan JetBrains Mono (400, 600) dari Google Fonts.
- [x] Ganti ikon emoji di UI dengan Lucide (atau SVG inline) (§10). Tidak ada emoji di view; ikon baru pakai SVG Lucide inline.
- [x] Set timezone `Asia/Jakarta` dan locale `id` di config (§10).
- [x] Buat helper format rupiah `Rp18.000` dan pakai di semua tampilan harga.
- [x] Pasang logo (setelah keputusan di Fase 0) sebagai favicon dan di navbar.

## Fase 2 — Data menu sesuai §5

- [x] Ubah skema `menus`:
  - tambah `slug` (unik, = kolom `id` di §5) dan `nama_asli`; kolom `nama` dipakai sebagai nama tema. Accessor `nama_lengkap` = "Nama tema — nama asli".
  - ganti `kategori` dari enum `minuman/makanan` ke: Espresso based, Manual brew, Kopi tradisional, Non-kopi, Kue, Gorengan, Paket, Layanan
  - `harga` jadi integer rupiah (sekarang `decimal(10,2)`)
  - `resep` boleh null (paket/layanan tidak punya resep)
- [x] Tulis ulang `MenuSeeder` dengan 16 item dari §5.
- [x] Panggil `MenuSeeder` dari `DatabaseSeeder`.
- [x] Tampilkan menu sebagai "Nama tema — nama asli" di semua tempat (kasir, barista, halaman publik) (§5 aturan).
- [ ] ~~Paket: relasi menu → item~~. Ditunda: `nama_asli` paket sudah memuat isinya ("Hotfix + 3 Snippet") dan kue di paket Deploy dipilih pelanggan. Buat relasi kalau nanti stok per item perlu dihitung.
- [x] Item `photobooth` diperlakukan sebagai layanan: tidak masuk antrian barista. Pesanan photobooth saja langsung `selesai`; di pesanan campuran barista tidak melihat item photobooth. Dites di `tests/Feature/KasirCheckoutTest.php`.

## Fase 3 — Halaman publik

- [x] Landing page baru (ganti `welcome.blade.php`): hero dengan tagline `Commit kopimu, push idemu.` dan slogan `ngopi · ngoding · ngedesain`.
- [x] Section menu dikelompokkan per kategori, gaya `menu = { }`.
- [x] Section fasilitas: ruang kerja (24 kursi, Wi-Fi, colokan), photobooth git snapshot, spot foto.
- [x] Jam buka 10.00–23.00 WIB, plus status "buka/tutup" berdasarkan jam WIB.
- [x] Section program pelanggan (§6) dan acara Jumat malam.
- [x] Copywriting mengikuti §9 (santai, istilah IT dijelaskan lewat nama asli).
- [ ] Lokasi & tautan media sosial: **ditunda**, belum ditentukan (§11). Jangan pakai `@gitcafe` sebelum dicek.

## Fase 4 — Kasir & transaksi

- [x] Diskon mahasiswa 10% (cek KTM manual): checkbox di kasir, tercatat di transaksi.
- [x] Promo pembukaan "v1.0 Release" 30%: tabel `promos`, jadwal diatur di Admin → Promo. Belum dijadwalkan (tanggal kosong).
- [x] Photobooth gratis untuk tiap paket Deploy selama promo.
- [x] Transaksi menyimpan `subtotal`, `diskon_jenis`, `diskon_persen`, `diskon_nominal`, `total_transaksi` (integer rupiah).
- [x] Diskon tidak ditumpuk: yang terbesar antara mahasiswa dan promo. Item gratis dipotong lebih dulu. Logika di `Transaksi::hitung()`.
- [x] Struk gaya terminal (`/kasir/struk/{id}`), siap cetak 80 mm.
- [x] Layar kasir menampilkan pratinjau subtotal, potongan, dan total dari server (`POST /kasir/hitung`).

## Fase 5 — Loyalitas "commit history"

- [x] Tabel `pelanggans` (no. HP unik, nama opsional, saldo stempel). Pelanggan baru terdaftar otomatis saat checkout dengan no. HP.
- [x] Stempel per minuman yang dibayar (Espresso based, Manual brew, Kopi tradisional, Non-kopi). **Paket dihitung 1 stempel** karena tiap paket berisi tepat satu minuman.
- [x] 9 stempel → 1 minuman gratis. **Yang digratiskan: minuman termahal di keranjang**, dan minuman gratis tidak mendapat stempel. Ditolak kalau stempel kurang atau tidak ada minuman.
- [x] Riwayat stempel ala `git log --stempel` di panel kasir (setelah tombol Cek) dan di struk.

## Fase 6 — Photobooth & acara

- [x] Sesi photobooth dihitung dari item transaksi (termasuk yang gratis dari promo), tampil di Laporan.
- [x] Jadwal acara (Admin → Acara): CRUD, saran otomatis Jumat berikutnya 19.00 dengan jenis bergantian; 3 acara terdekat tampil di halaman depan.

## Fase 7 — Laporan admin

- [x] Admin → Laporan, dengan rentang tanggal (default bulan ini), berdasarkan `tanggal_transaksi`.
- [x] Porsi pendapatan per kelompok vs target §7 (minuman 55%, kue+gorengan 30%, photobooth 10%, paket & lainnya 5%), dihitung sebelum diskon persen.
- [x] Transaksi per hari vs titik impas 25/hari.
- [x] Rata-rata nilai transaksi vs estimasi Rp28.000.

## Fase 8 — Kebersihan kode

- [x] Hapus route placeholder `/antrian`, `/staff`, `/absensi-legacy`, serta `/kasir/transaksi` dan `/kasir/menu` (view-nya tidak pernah ada).
- [x] Hapus `UpdateUserRolesSeeder` (isinya nama karyawan dari proyek asal). `LinkUserKaryawanSeeder` dipertahankan: masih berguna untuk membuat login massal bagi karyawan (password default `password123`, ganti setelah dipakai).
- [x] Migrasi `update_kehadiran_status_enum` dibuat portabel, sehingga test suite (SQLite) bisa jalan.
- [x] Kolom `transaksis.nama_pelanggan` tidak pernah dibuat (migrasi stub kosong), sehingga checkout kasir selalu error 500. Ditambah migrasi `2026_12_17_000002`.
- [x] Role `staff` (dipakai registrasi) ditambahkan ke `RoleSeeder`. Absensi dibuka untuk `staff|karyawan|kasir|barista`. Resource admin `karyawan/{karyawan}` dibatasi ke angka supaya tidak menimpa `/karyawan/profile`.
- [x] `RegistrationTest` disesuaikan dengan form registrasi gitcafe (buat akun staff + data karyawan, lalu ke halaman login).
- [x] Alpine CDN dihapus dari layout admin (sudah dimuat lewat `app.js`).
- [x] Hapus view tak terpakai: `admin-backup`, `admin-new`, `karyawan.blade.php`, `karyawan/dashboard.blade.php` (kosong).
- [x] README ditulis ulang: gitcafe, setup MySQL, akun default, aturan diskon.
- [x] Tes: `KasirCheckoutTest`, `HitungTransaksiTest`, `PromoTest`, `AcaraTest`, `LaporanTest`. Total 46 tes lolos.

## Catatan lanjutan

- [ ] `TransaksiSeeder` selalu memulai kode dari `TRX...001`, jadi bentrok kalau hari itu sudah ada transaksi. Seeder ini juga belum mengisi `subtotal`.
- [ ] Form registrasi publik mengizinkan memilih posisi `admin` (hanya data karyawan; role tetap `staff`). Pertimbangkan menutup registrasi publik atau menghapus opsi itu.
- [ ] Halaman admin lama (gaji, karyawan, dll.) masih memakai warna status hijau/oranye/cyan bawaan; sudah terbaca di kedua tema tapi belum memakai token gitcafe.

---

## Di luar cakupan sampai ada info dari tim (§11)

- Lokasi pasti kafe, akun media sosial resmi.
- Integrasi GoFood/GrabFood/ShopeeFood.
- Payment gateway, fitur lupa password (sudah tercatat di README sebagai belum ada).
- Cek merek "gitcafe" ke DJKI.
