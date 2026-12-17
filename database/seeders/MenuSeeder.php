<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

/** Menu awal gitcafe, sumber: docs/images/product.md §5. Resep dibiarkan kosong (belum ditentukan). */
class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $menus = [
            ['hello-world', 'espresso', 'Hello World', 'Kopi susu gula aren', 18000],
            ['dark-mode', 'espresso', 'Dark Mode', 'Americano', 15000],
            ['pixel-perfect', 'espresso', 'Pixel Perfect', 'Cappuccino', 22000],
            ['gradient-latte', 'espresso', 'Gradient Latte', 'Caffe latte', 22000],
            ['main-branch', 'manual-brew', 'main branch', 'V60 / Japanese iced arabika (Java Preanger atau Gayo)', 25000],
            ['dev-branch', 'manual-brew', 'dev branch', 'V60 atau Vietnam drip robusta Jawa Barat', 18000],
            ['hotfix', 'kopi-tradisional', 'Hotfix', 'Kopi tubruk arabika/robusta', 10000],
            ['rgb-choco', 'non-kopi', 'RGB Choco', 'Cokelat panas/dingin', 18000],
            ['kerning-tea', 'non-kopi', 'Kerning Tea', 'Teh tarik', 15000],
            ['lorem-ipsum-cheesecake', 'kue', 'Lorem Ipsum Cheesecake', 'Cheesecake (per potong)', 25000],
            ['dark-theme-forest', 'kue', 'Dark Theme Forest', 'Black forest (per potong)', 22000],
            ['snippet', 'gorengan', 'Snippet', 'Pisang, bala-bala, singkong, ubi, atau telo (per buah)', 2500],
            ['node-modules', 'gorengan', 'node_modules', 'Campuran 5 gorengan', 10000],
            ['paket-commit', 'paket', 'Commit', 'Hotfix + 3 Snippet', 15000],
            ['paket-deploy', 'paket', 'Deploy', 'main branch + 1 potong kue', 45000],
            ['photobooth', 'layanan', 'git snapshot', '1 sesi photobooth (foto strip cetak)', 15000],
        ];

        foreach ($menus as [$slug, $kategori, $nama, $namaAsli, $harga]) {
            Menu::updateOrCreate(
                ['slug' => $slug],
                ['kategori' => $kategori, 'nama' => $nama, 'nama_asli' => $namaAsli, 'harga' => $harga],
            );
        }
    }
}
