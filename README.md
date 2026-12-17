# gitcafe

`Commit kopimu, push idemu.`

Sistem kafe gitcafe: halaman publik, kasir (POS), antrian barista, absensi, dan panel admin. Konteks produk ada di [`docs/images/product.md`](docs/images/product.md), rencana kerja di [`task.md`](task.md).

Dibangun dengan Laravel 12, Blade, Tailwind, dan MySQL. Fork dari aplikasi kafe Laravel lain (warkovel).

## Fitur

- **Halaman publik** (`/`): menu dengan nama tema dan nama asli, fasilitas, status buka/tutup (WIB), program pelanggan, acara Jumat malam.
- **Kasir** (`/kasir`): keranjang, diskon mahasiswa 10%, promo v1.0 Release, stempel *commit history* lewat no. HP (beli 9 minuman, gratis 1), struk bergaya terminal yang bisa dicetak.
- **Barista** (`/barista`): antrian pesanan. Photobooth tidak masuk antrian.
- **Admin**: menu, karyawan, gaji, kehadiran, user, transaksi, promo, acara, dan laporan penjualan vs titik impas.
- **Absensi** (`/absensi`): untuk semua posisi staf.
- Tema gelap (default) dan terang, format harga `Rp18.000`, zona waktu Asia/Jakarta.

## Aturan diskon

1. Item gratis dipotong dulu: photobooth gratis untuk tiap paket Deploy selama promo, dan 1 minuman termahal kalau pelanggan menukar 9 stempel.
2. Setelah itu satu diskon persen: yang terbesar antara diskon mahasiswa (10%) dan promo aktif. Tidak ditumpuk.

Logikanya ada di `Transaksi::hitung()` dan dites di `tests/Feature/HitungTransaksiTest.php`.

## Pengembangan

Prasyarat: PHP 8.2+, Composer, Node.js 20.19+ atau 22.12+, MySQL (misalnya dari Laragon).

```bash
git clone https://github.com/Fakhrezy/gitcafe.git
cd gitcafe
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Buat database `gitcafe` di MySQL (setelan default di `.env.example`: user `root` tanpa password), lalu:

```bash
php artisan migrate:fresh --seed
php artisan storage:link
npm run build        # atau `npm run dev` saat mengubah tampilan
php artisan serve
```

Buka http://127.0.0.1:8000.

### Akun bawaan seeder

Semua password: `password`.

| Email | Role |
| --- | --- |
| admin@cafe.com | admin |
| kasir@cafe.com | kasir |
| barista@cafe.com | barista |
| karyawan@cafe.com | karyawan |

Data transaksi contoh (opsional, 7 hari terakhir): `php artisan db:seed --class=TransaksiSeeder`. Jalankan di database yang belum punya transaksi hari ini.

### Promo pembukaan

Promo **v1.0 Release** (30%) sudah ada tapi belum dijadwalkan. Atur tanggal mulai dan selesai di Admin → Promo.

### Tes

```bash
php artisan test
```

Tes memakai SQLite in-memory, jadi tidak menyentuh database MySQL.

## Belum ada

- Lupa password, payment gateway.
- Lokasi pasti, akun media sosial, dan logo final (lihat `task.md` bagian 0).
