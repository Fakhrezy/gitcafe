<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menu gitcafe (product.md §5): `nama` = nama tema, `nama_asli` = nama produk,
 * `slug` = id di product.md, kategori bebas (dicek di aplikasi), harga integer rupiah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('id');
            $table->string('nama_asli')->nullable()->after('nama');
            $table->string('kategori', 30)->change();
            $table->unsignedInteger('harga')->change();
            $table->text('resep')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Kembalikan data ke nilai lama dulu, supaya kolom bisa dikembalikan ke enum/NOT NULL.
        DB::table('menus')->whereIn('kategori', ['espresso', 'manual-brew', 'kopi-tradisional', 'non-kopi'])->update(['kategori' => 'minuman']);
        DB::table('menus')->where('kategori', '!=', 'minuman')->update(['kategori' => 'makanan']);
        DB::table('menus')->whereNull('resep')->update(['resep' => '']);

        Schema::table('menus', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'nama_asli']);
            $table->decimal('harga', 10, 2)->change();
            $table->text('resep')->nullable(false)->change();
            $table->enum('kategori', ['minuman', 'makanan'])->change();
        });
    }
};
