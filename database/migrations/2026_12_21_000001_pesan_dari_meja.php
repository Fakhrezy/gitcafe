<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pesan dari meja: pelanggan scan QR di meja, pesan, bayar QRIS.
 * Status 'bayar' = menunggu kasir mengonfirmasi pembayaran; 'batal' = dibatalkan kasir.
 * transaksis.meja menyimpan nama meja saat memesan, jadi riwayat tetap utuh walau mejanya dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mejas', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 30)->unique();
            $table->timestamps();
        });

        // Meja awal; admin menambah/menghapus lewat halaman "QR Meja".
        DB::table('mejas')->insert(array_map(fn ($n) => [
            'nama' => "Meja {$n}", 'created_at' => now(), 'updated_at' => now(),
        ], range(1, 10)));

        Schema::table('transaksis', function (Blueprint $table) {
            $table->enum('status', ['bayar', 'antri', 'proses', 'selesai', 'batal'])->default('antri')->change();
            $table->string('meja', 30)->nullable()->after('nama_pelanggan');
            $table->string('metode_bayar', 10)->nullable()->after('meja');
        });
    }

    public function down(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            $table->dropColumn(['meja', 'metode_bayar']);
            $table->enum('status', ['antri', 'proses', 'selesai'])->default('antri')->change();
        });
        Schema::dropIfExists('mejas');
    }
};
