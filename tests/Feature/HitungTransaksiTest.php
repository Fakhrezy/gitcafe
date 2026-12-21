<?php

use App\Models\Promo;
use App\Models\Transaksi;

// Aturan diskon gitcafe (product.md §6): diskon persen tidak ditumpuk, ambil yang terbesar.
$item = fn (string $slug, string $kategori, int $harga, int $jumlah = 1) => compact('slug', 'kategori', 'harga', 'jumlah');

beforeEach(fn () => $this->promo = new Promo(['nama' => 'v1.0 Release', 'persen' => 30, 'beli_slug' => 'paket-deploy', 'gratis_slug' => 'photobooth']));

test('tanpa diskon', function () use ($item) {
    $h = Transaksi::hitung([$item('hello-world', 'espresso', 18000, 2), $item('snippet', 'gorengan', 2500, 3)]);

    expect($h)->toMatchArray(['subtotal' => 43500, 'diskon_nominal' => 0, 'total' => 43500, 'diskon_persen' => 0, 'diskon_jenis' => null, 'stempel_didapat' => 2]);
});

test('diskon mahasiswa 10%', function () use ($item) {
    $h = Transaksi::hitung([$item('hello-world', 'espresso', 18000, 2)], mahasiswa: true);

    expect($h)->toMatchArray(['diskon_persen' => 10, 'diskon_nominal' => 3600, 'total' => 32400]);
});

test('mahasiswa saat promo: tidak ditumpuk, pakai 30%', function () use ($item) {
    $h = Transaksi::hitung([$item('hello-world', 'espresso', 18000, 2)], mahasiswa: true, promo: $this->promo);

    expect($h)->toMatchArray(['diskon_persen' => 30, 'diskon_nominal' => 10800, 'total' => 25200])
        ->and($h['diskon_jenis'])->toBe('Promo v1.0 Release 30%');
});

test('promo: photobooth gratis per paket Deploy, lalu diskon 30%', function () use ($item) {
    $h = Transaksi::hitung([$item('paket-deploy', 'paket', 45000), $item('photobooth', 'layanan', 15000, 2)], promo: $this->promo);

    // 75.000 - 15.000 (1 photobooth gratis) = 60.000; 30% = 18.000
    expect($h)->toMatchArray(['subtotal' => 75000, 'diskon_nominal' => 33000, 'total' => 42000, 'stempel_didapat' => 1])
        ->and($h['items'][1]['gratis'])->toBe(1);
});

test('tanpa promo, photobooth tetap bayar walau beli Deploy', function () use ($item) {
    $h = Transaksi::hitung([$item('paket-deploy', 'paket', 45000), $item('photobooth', 'layanan', 15000)]);

    expect($h['total'])->toBe(60000);
});

test('tukar stempel: minuman termahal gratis dan tidak dapat stempel', function () use ($item) {
    $h = Transaksi::hitung([$item('hotfix', 'kopi-tradisional', 10000), $item('main-branch', 'manual-brew', 25000), $item('snippet', 'gorengan', 2500)], tukarStempel: true);

    expect($h)->toMatchArray(['subtotal' => 37500, 'diskon_nominal' => 25000, 'total' => 12500, 'stempel_didapat' => 1, 'stempel_ditukar' => 9])
        ->and($h['items'][1]['gratis'])->toBe(1);
});

test('tukar stempel tanpa minuman ditolak', function () use ($item) {
    Transaksi::hitung([$item('snippet', 'gorengan', 2500)], tukarStempel: true);
})->throws(InvalidArgumentException::class);

test('promo menu tertentu: diskon hanya untuk menu yang dipilih', function () use ($item) {
    $promo = new Promo(['nama' => 'Kue Jumat', 'persen' => 20, 'menu_diskon' => ['lorem-ipsum-cheesecake']]);
    $h = Transaksi::hitung([$item('lorem-ipsum-cheesecake', 'kue', 25000, 2), $item('hello-world', 'espresso', 18000)], promo: $promo);

    // 20% dari 50.000 (kue saja) = 10.000; kopi tetap harga normal
    expect($h)->toMatchArray(['subtotal' => 68000, 'diskon_nominal' => 10000, 'total' => 58000, 'diskon_persen' => 20]);
});

test('promo menu tertentu vs mahasiswa: pakai potongan yang lebih besar', function () use ($item) {
    $promo = new Promo(['nama' => 'Gorengan', 'persen' => 20, 'menu_diskon' => ['snippet']]);
    // promo: 20% x 5.000 = 1.000; mahasiswa: 10% x 41.000 = 4.100 -> mahasiswa menang
    $h = Transaksi::hitung([$item('snippet', 'gorengan', 2500, 2), $item('hello-world', 'espresso', 18000, 2)], mahasiswa: true, promo: $promo);

    expect($h)->toMatchArray(['diskon_persen' => 10, 'diskon_nominal' => 4100])
        ->and($h['diskon_jenis'])->toBe('Diskon mahasiswa 10%');
});

test('beli 1 gratis 1 menu yang sama, tanpa diskon persen', function () use ($item) {
    $promo = new Promo(['nama' => 'BOGO', 'persen' => 0, 'beli_slug' => 'hello-world', 'gratis_slug' => 'hello-world']);
    $h = Transaksi::hitung([$item('hello-world', 'espresso', 18000, 3)], promo: $promo);

    // 3 porsi: 1 gratis
    expect($h)->toMatchArray(['subtotal' => 54000, 'diskon_nominal' => 18000, 'total' => 36000, 'diskon_persen' => 0])
        ->and($h['items'][0]['gratis'])->toBe(1);
});

test('beli X gratis Y: menu gratis dibatasi jumlah menu yang dibeli', function () use ($item) {
    $promo = new Promo(['nama' => 'Kopi + gorengan', 'persen' => 0, 'beli_slug' => 'hello-world', 'gratis_slug' => 'snippet']);
    $h = Transaksi::hitung([$item('hello-world', 'espresso', 18000, 1), $item('snippet', 'gorengan', 2500, 3)], promo: $promo);

    expect($h['items'][1]['gratis'])->toBe(1)->and($h['total'])->toBe(18000 + 2 * 2500);
});
