<?php

use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\User;
use Database\Seeders\MenuSeeder;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed([RoleSeeder::class, MenuSeeder::class]);
    $this->kasir = User::factory()->create()->assignRole('kasir');
    $this->barista = User::factory()->create()->assignRole('barista');
});

function checkout($test, array $slugJumlah): Transaksi
{
    foreach ($slugJumlah as $slug => $jumlah) {
        $test->actingAs($test->kasir)->postJson('/kasir/cart/add', [
            'menu_id' => Menu::where('slug', $slug)->value('id'),
            'jumlah' => $jumlah,
        ])->assertOk();
    }
    $test->actingAs($test->kasir)->postJson('/kasir/checkout', ['nama_pelanggan' => 'Uji'])->assertOk();

    return Transaksi::latest('id')->first();
}

test('rupiah mengikuti format gitcafe', function () {
    expect(rupiah(18000))->toBe('Rp18.000')
        ->and(rupiah('2500.00'))->toBe('Rp2.500')
        ->and(rupiah(null))->toBe('Rp0');
});

test('menu tampil dengan nama tema dan nama asli', function () {
    expect(Menu::where('slug', 'hello-world')->first()->nama_lengkap)
        ->toBe('Hello World — Kopi susu gula aren');
});

test('pesanan photobooth saja langsung selesai', function () {
    $t = checkout($this, ['photobooth' => 1]);

    expect($t->status)->toBe('selesai')
        ->and($t->nama_pelanggan)->toBe('Uji')
        ->and((int) $t->total_transaksi)->toBe(15000);
});

test('pesanan campuran masuk antrian, barista tidak melihat photobooth', function () {
    $t = checkout($this, ['hello-world' => 2, 'photobooth' => 1]);

    expect($t->status)->toBe('antri')
        ->and((int) $t->total_transaksi)->toBe(51000)
        ->and(array_column($t->pesanan, 'kategori'))->toBe(['espresso', 'layanan']);

    $nama = collect($this->actingAs($this->barista)->getJson("/barista/orders/{$t->id}/details")->json('data.pesanan'))->pluck('nama');
    expect($nama->all())->toBe(['Hello World — Kopi susu gula aren']);
});

test('checkout dengan no. HP mencatat stempel commit history', function () {
    $this->actingAs($this->kasir);
    checkout($this, ['hello-world' => 2, 'paket-commit' => 1, 'snippet' => 2]);
    $this->postJson('/kasir/cart/add', ['menu_id' => Menu::where('slug', 'dark-mode')->value('id'), 'jumlah' => 1]);
    $this->postJson('/kasir/checkout', ['no_hp' => '+62 812-3456-7890', 'nama_pelanggan' => 'Raka'])->assertOk();

    $p = \App\Models\Pelanggan::where('no_hp', '081234567890')->first();
    expect($p->stempel)->toBe(1)->and($p->nama)->toBe('Raka');

    $this->getJson('/kasir/pelanggan?no_hp=081234567890')->assertOk()
        ->assertJson(['terdaftar' => true, 'stempel' => 1, 'bisa_tukar' => false]);
});

test('tukar stempel ditolak kalau belum 9, diterima kalau cukup', function () {
    $p = \App\Models\Pelanggan::create(['no_hp' => '081111111111', 'stempel' => 8]);
    $this->actingAs($this->kasir)->postJson('/kasir/cart/add', ['menu_id' => Menu::where('slug', 'main-branch')->value('id'), 'jumlah' => 1]);

    $this->postJson('/kasir/checkout', ['no_hp' => '081111111111', 'tukar_stempel' => true])->assertStatus(422);
    expect(Transaksi::count())->toBe(0);

    $p->update(['stempel' => 9]);
    $res = $this->postJson('/kasir/checkout', ['no_hp' => '081111111111', 'tukar_stempel' => true])->assertOk();

    expect($res->json('total'))->toBe(0)
        ->and($p->fresh()->stempel)->toBe(0);
    $this->get($res->json('struk_url'))->assertOk()->assertSee('1 minuman gratis (commit history)');
});

test('pratinjau total memakai promo aktif', function () {
    \App\Models\Promo::where('kode', 'v1-release')->update(['mulai' => now()->subDay(), 'selesai' => now()->addDays(6)]);
    $this->actingAs($this->kasir)->postJson('/kasir/cart/add', ['menu_id' => Menu::where('slug', 'paket-deploy')->value('id'), 'jumlah' => 1]);
    $this->postJson('/kasir/cart/add', ['menu_id' => Menu::where('slug', 'photobooth')->value('id'), 'jumlah' => 1]);

    $this->postJson('/kasir/hitung', ['mahasiswa' => true])->assertOk()
        ->assertJson(['subtotal' => 60000, 'diskon_persen' => 30, 'total' => 31500]);
});
