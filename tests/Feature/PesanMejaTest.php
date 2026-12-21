<?php

use App\Models\Meja;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\User;
use Database\Seeders\MenuSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    $this->seed([RoleSeeder::class, MenuSeeder::class]);
    $this->kasir = User::factory()->create()->assignRole('kasir');
    $this->admin = User::factory()->create()->assignRole('admin');
});

function meja(string $nama): Meja
{
    return Meja::where('nama', $nama)->firstOrFail();
}

function pesanMeja($test, Meja $meja, array $items, string $nama = 'Rani')
{
    return $test->post(URL::signedRoute('pesan.store', $meja), ['nama_pelanggan' => $nama, 'items' => $items]);
}

test('pesanan meja menunggu bayar, harga dari server, tidak masuk barista/laporan', function () {
    $id = Menu::where('slug', 'hello-world')->value('id');
    pesanMeja($this, meja('Meja 3'), [['menu_id' => $id, 'jumlah' => 2], ['menu_id' => $id, 'jumlah' => 1], ['menu_id' => $id, 'jumlah' => 1, 'harga' => 1]])
        ->assertRedirect();

    $t = Transaksi::latest('id')->first();
    expect($t->status)->toBe('bayar')
        ->and($t->meja)->toBe('Meja 3')
        ->and($t->metode_bayar)->toBe('qris')
        ->and($t->pesanan)->toHaveCount(1)
        ->and($t->pesanan[0]['jumlah'])->toBe(4)
        ->and((int) $t->total_transaksi)->toBe(4 * 18000)
        ->and(Transaksi::terbayar()->count())->toBe(0);

    $this->get(URL::signedRoute('pesan.status', $t))->assertOk()->assertSee('Rp72.000');
});

test('kasir lunas meneruskan ke antrian, batal tidak bisa setelah lunas', function () {
    pesanMeja($this, meja('Meja 1'), [['menu_id' => Menu::where('slug', 'hello-world')->value('id'), 'jumlah' => 1]]);
    $t = Transaksi::latest('id')->first();

    $this->actingAs($this->kasir)->get('/kasir')->assertSee('Meja 1');
    $this->actingAs($this->kasir)->post(route('kasir.meja.lunas', $t))->assertRedirect();
    expect($t->fresh()->status)->toBe('antri');

    $this->actingAs($this->kasir)->post(route('kasir.meja.batal', $t))->assertStatus(422);
});

test('pesanan photobooth saja langsung selesai setelah lunas', function () {
    pesanMeja($this, meja('Meja 2'), [['menu_id' => Menu::where('slug', 'photobooth')->value('id'), 'jumlah' => 1]]);
    $t = Transaksi::latest('id')->first();
    $this->actingAs($this->kasir)->post(route('kasir.meja.lunas', $t));
    expect($t->fresh()->status)->toBe('selesai');
});

test('url tanpa tanda tangan dan pembeli lain ditolak', function () {
    $m = meja('Meja 1');
    $this->get("/meja/{$m->id}")->assertForbidden();
    $this->get(URL::signedRoute('pesan.show', $m))->assertOk()->assertSee('Meja 1');

    pesanMeja($this, $m, [['menu_id' => Menu::first()->id, 'jumlah' => 1]]);
    $this->get('/pesanan/' . Transaksi::latest('id')->value('kode_transaksi'))->assertForbidden();
    $this->post(route('kasir.meja.lunas', Transaksi::latest('id')->first()))->assertRedirect('/login');
});

test('admin melihat QR semua meja; kasir tidak boleh', function () {
    $this->actingAs($this->admin)->get('/admin/meja-qr')->assertOk()
        ->assertSee('Meja 10')->assertSee('data:image/svg+xml', false);
    $this->actingAs($this->kasir)->get('/admin/meja-qr')->assertForbidden();
});

test('admin menambah dan menghapus meja; QR meja terhapus tidak berlaku, riwayat tetap', function () {
    $this->actingAs($this->admin)->post('/admin/meja', ['nama' => 'Teras A'])->assertRedirect('/admin/meja-qr');
    $this->actingAs($this->admin)->post('/admin/meja', ['nama' => 'Teras A'])->assertSessionHasErrors('nama');
    $teras = meja('Teras A');
    $urlTeras = URL::signedRoute('pesan.show', $teras);
    $this->get($urlTeras)->assertOk()->assertSee('Teras A');

    pesanMeja($this, $teras, [['menu_id' => Menu::first()->id, 'jumlah' => 1]]);
    $this->actingAs($this->admin)->delete(route('meja.destroy', $teras))->assertRedirect('/admin/meja-qr');

    $this->get($urlTeras)->assertNotFound();
    expect(Transaksi::latest('id')->value('meja'))->toBe('Teras A');

    $this->actingAs($this->kasir)->delete(route('meja.destroy', meja('Meja 1')))->assertForbidden();
    $this->actingAs($this->kasir)->post('/admin/meja', ['nama' => 'Liar'])->assertForbidden();
});

test('admin mencetak QR satu meja atau semua meja', function () {
    $this->actingAs($this->admin)->get(route('meja.cetak', meja('Meja 2')))->assertOk()
        ->assertSee('Meja 2')->assertDontSee('Meja 3')->assertSee('data:image/svg+xml', false);
    $this->actingAs($this->admin)->get(route('meja.cetak'))->assertOk()->assertSee('Meja 1')->assertSee('Meja 10');
    $this->actingAs($this->kasir)->get(route('meja.cetak', meja('Meja 2')))->assertForbidden();
});
