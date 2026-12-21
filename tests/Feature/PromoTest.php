<?php

use App\Models\Promo;
use App\Models\User;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->admin = User::factory()->create()->assignRole('admin');
    $this->promo = Promo::where('kode', 'v1-release')->first();
});

test('promo pembukaan belum aktif sebelum dijadwalkan', function () {
    expect(Promo::aktif())->toBeNull();
});

test('admin menjadwalkan promo, lalu promo aktif', function () {
    $this->actingAs($this->admin)->put("/promo/{$this->promo->id}", [
        'nama' => 'v1.0 Release', 'persen' => 30,
        'mulai' => now('Asia/Jakarta')->toDateString(), 'selesai' => now('Asia/Jakarta')->addDays(6)->toDateString(),
    ])->assertRedirect('/promo');

    expect(Promo::aktif()?->is($this->promo))->toBeTrue();
});

test('tanggal selesai sebelum mulai ditolak', function () {
    $this->actingAs($this->admin)->put("/promo/{$this->promo->id}", [
        'nama' => 'v1.0 Release', 'persen' => 30, 'mulai' => '2027-01-10', 'selesai' => '2027-01-01',
    ])->assertSessionHasErrors('selesai');
});

test('admin menambah promo menu tertentu + beli X gratis Y, lalu menghapusnya', function () {
    $this->seed(\Database\Seeders\MenuSeeder::class);
    $this->actingAs($this->admin)->post('/promo', [
        'nama' => 'Promo Natal', 'persen' => 15, 'menu_diskon' => ['lorem-ipsum-cheesecake'],
        'beli_slug' => 'hello-world', 'gratis_slug' => 'snippet',
        'mulai' => now('Asia/Jakarta')->toDateString(), 'selesai' => now('Asia/Jakarta')->addDay()->toDateString(),
    ])->assertRedirect('/promo');

    $promo = Promo::where('nama', 'Promo Natal')->firstOrFail();
    expect($promo->menu_diskon)->toBe(['lorem-ipsum-cheesecake'])
        ->and($promo->kode)->not->toBeEmpty()
        ->and(Promo::aktif()?->is($promo))->toBeTrue()
        ->and($promo->deskripsi)->toContain('15%')->toContain('gratis');

    $this->actingAs($this->admin)->get('/promo')->assertOk()->assertSee('Promo Natal');
    $this->actingAs($this->admin)->delete("/promo/{$promo->id}")->assertRedirect('/promo');
    expect(Promo::find($promo->id))->toBeNull();
});

test('promo tanpa diskon dan tanpa beli-gratis ditolak; beli tanpa gratis ditolak', function () {
    $this->seed(\Database\Seeders\MenuSeeder::class);
    $this->actingAs($this->admin)->post('/promo', ['nama' => 'Kosong', 'persen' => 0])->assertSessionHasErrors('persen');
    $this->actingAs($this->admin)->post('/promo', ['nama' => 'Setengah', 'persen' => 0, 'beli_slug' => 'hello-world'])->assertSessionHasErrors('gratis_slug');
    $this->actingAs($this->admin)->post('/promo', ['nama' => 'Ngawur', 'persen' => 10, 'menu_diskon' => ['tidak-ada']])->assertSessionHasErrors('menu_diskon.0');
    expect(Promo::count())->toBe(1);
});

test('kasir tidak bisa mengelola promo', function () {
    $kasir = User::factory()->create()->assignRole('kasir');
    $this->actingAs($kasir)->post('/promo', ['nama' => 'X', 'persen' => 50])->assertForbidden();
    $this->actingAs($kasir)->delete("/promo/{$this->promo->id}")->assertForbidden();
});

test('halaman depan menampilkan promo yang sedang berlaku, bukan yang sudah lewat', function () {
    $this->seed(\Database\Seeders\MenuSeeder::class);
    $this->get('/')->assertOk()->assertDontSee('Promo berlangsung')->assertDontSee('id="agenda"', false);

    Promo::create(['nama' => 'Promo Lama', 'persen' => 50, 'mulai' => now()->subMonth(), 'selesai' => now()->subWeek()]);
    $this->promo->update(['mulai' => now()->subDay(), 'selesai' => now()->addDays(6)]);

    $this->get('/')->assertOk()
        ->assertSeeInOrder(['Promo berlangsung', 'v1.0 Release', 'Diskon 30% semua menu + beli Deploy gratis git snapshot'])
        ->assertDontSee('Promo Lama');
});
