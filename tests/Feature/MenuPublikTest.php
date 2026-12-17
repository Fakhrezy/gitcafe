<?php

use App\Models\Menu;
use Database\Seeders\MenuSeeder;

test('halaman menu publik menampilkan kartu: nama, nama asli, deskripsi, gambar, harga', function () {
    $this->seed(MenuSeeder::class);
    Menu::where('slug', 'hello-world')->update(['deskripsi' => 'Espresso, susu, gula aren.', 'gambar' => 'menu/hello.jpg']);

    $this->get('/daftar-menu')->assertOk()
        ->assertSeeInOrder(['Espresso based', 'Hello World', 'Kopi susu gula aren', 'Espresso, susu, gula aren.', 'Rp18.000'])
        ->assertSee('storage/menu/hello.jpg', false)
        ->assertSee('git snapshot')
        ->assertSee('Rp2.500');
});
