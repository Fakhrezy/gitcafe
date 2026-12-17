<?php

use App\Http\Controllers\LaporanController;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\MenuSeeder;
use Database\Seeders\RoleSeeder;

test('laporan: porsi kelompok, photobooth, dan titik impas', function () {
    $this->seed(MenuSeeder::class);
    $hariIni = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
    $buat = fn ($tanggal, array $pesanan, int $total) => Transaksi::create([
        'tanggal_transaksi' => $tanggal, 'pesanan' => $pesanan, 'total_transaksi' => $total, 'status' => 'selesai',
    ]);

    // Hari ini: 25 transaksi minuman (impas). Kemarin: kue + paket Deploy dengan 1 photobooth gratis.
    foreach (range(1, 25) as $_) {
        $buat($hariIni, [['kategori' => 'espresso', 'harga' => 18000, 'jumlah' => 1]], 18000);
    }
    $buat($hariIni->subDay(), [
        ['kategori' => 'kue', 'harga' => 25000, 'jumlah' => 2],
        ['kategori' => 'paket', 'harga' => 45000, 'jumlah' => 1],
        ['kategori' => 'layanan', 'harga' => 15000, 'jumlah' => 2, 'gratis' => 1],
    ], 77000);

    $r = LaporanController::ringkas(Transaksi::all(), $hariIni->subDay(), $hariIni->endOfDay());

    expect($r['jumlah'])->toBe(26)
        ->and($r['total'])->toBe(25 * 18000 + 77000)
        ->and($r['hariImpas'])->toBe(1)
        ->and($r['photobooth'])->toBe(['sesi' => 2, 'gratis' => 1])
        ->and($r['porsi']['minuman']['nilai'])->toBe(450000)
        ->and($r['porsi']['kue-gorengan']['nilai'])->toBe(50000)
        ->and($r['porsi']['photobooth']['nilai'])->toBe(15000)
        ->and($r['porsi']['lainnya']['nilai'])->toBe(45000);
});

test('halaman laporan bisa dibuka admin, tidak oleh kasir', function () {
    $this->seed(RoleSeeder::class);
    $this->actingAs(User::factory()->create()->assignRole('admin'))->get('/laporan')->assertOk()->assertSee('Porsi pendapatan');
    $this->actingAs(User::factory()->create()->assignRole('kasir'))->get('/laporan')->assertForbidden();
});
