<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Migrasi 2025_07_29_210722 hanya stub kosong, padahal checkout kasir menyimpan nama_pelanggan. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('transaksis', 'nama_pelanggan')) {
            Schema::table('transaksis', function (Blueprint $table) {
                $table->string('nama_pelanggan')->nullable()->after('total_transaksi');
            });
        }
    }

    public function down(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            $table->dropColumn('nama_pelanggan');
        });
    }
};
