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
