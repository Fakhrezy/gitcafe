<?php

use App\Models\Acara;
use App\Models\User;
use Database\Seeders\RoleSeeder;

test('acara dari admin tampil di halaman depan, yang sudah lewat tidak', function () {
    $this->seed(RoleSeeder::class);
    $admin = User::factory()->create()->assignRole('admin');

    $this->actingAs($admin)->post('/acara', [
        'jenis' => 'design-critique', 'judul' => 'Review UI tugas akhir', 'mulai' => now()->next('Friday')->setTime(19, 0)->format('Y-m-d H:i'),
    ])->assertRedirect('/acara');
    Acara::create(['jenis' => 'ngoding-bareng', 'judul' => 'Acara lama', 'mulai' => now()->subWeek()]);

    $this->get('/')->assertOk()
        ->assertSeeInOrder(['Agenda', 'design critique night', 'Review UI tugas akhir'])
        ->assertDontSee('Acara lama');
});

test('jenis acara di luar daftar ditolak', function () {
    $this->seed(RoleSeeder::class);
    $this->actingAs(User::factory()->create()->assignRole('admin'))
        ->post('/acara', ['jenis' => 'karaoke', 'judul' => 'x', 'mulai' => now()->addDay()])
        ->assertSessionHasErrors('jenis');
});
