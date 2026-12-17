<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Promo, pelanggan (stempel commit history), dan rincian diskon di transaksi (product.md §6). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promos', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->unsignedTinyInteger('persen');
            $table->date('mulai')->nullable();
            $table->date('selesai')->nullable();
            $table->timestamps();
        });

        // Promo pembukaan; tanggal diisi admin saat kafe benar-benar buka.
        DB::table('promos')->insert([
            'kode' => 'v1-release', 'nama' => 'v1.0 Release', 'persen' => 30,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        Schema::create('pelanggans', function (Blueprint $table) {
            $table->id();
            $table->string('no_hp', 20)->unique();
            $table->string('nama')->nullable();
            $table->unsignedInteger('stempel')->default(0);
            $table->timestamps();
        });

        Schema::table('transaksis', function (Blueprint $table) {
            $table->unsignedInteger('subtotal')->default(0)->after('pesanan');
            $table->string('diskon_jenis')->nullable()->after('subtotal');
            $table->unsignedTinyInteger('diskon_persen')->default(0)->after('diskon_jenis');
            $table->unsignedInteger('diskon_nominal')->default(0)->after('diskon_persen');
            $table->unsignedInteger('total_transaksi')->change();
            $table->foreignId('pelanggan_id')->nullable()->after('nama_pelanggan')->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('stempel_didapat')->default(0)->after('pelanggan_id');
            $table->unsignedTinyInteger('stempel_ditukar')->default(0)->after('stempel_didapat');
        });

        // Transaksi lama: subtotal = total (belum ada diskon).
        DB::table('transaksis')->update(['subtotal' => DB::raw('total_transaksi')]);
    }

    public function down(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pelanggan_id');
            $table->dropColumn(['subtotal', 'diskon_jenis', 'diskon_persen', 'diskon_nominal', 'stempel_didapat', 'stempel_ditukar']);
            $table->decimal('total_transaksi', 10, 2)->change();
        });
        Schema::dropIfExists('pelanggans');
        Schema::dropIfExists('promos');
    }
};
