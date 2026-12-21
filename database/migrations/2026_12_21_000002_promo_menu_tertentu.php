<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Promo yang bisa diatur admin: diskon persen untuk semua menu atau menu tertentu (menu_diskon, slug),
 * dan/atau bonus "beli X gratis Y" (beli_slug -> gratis_slug).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promos', function (Blueprint $table) {
            $table->json('menu_diskon')->nullable()->after('persen'); // null = semua menu
            $table->string('beli_slug')->nullable()->after('menu_diskon');
            $table->string('gratis_slug')->nullable()->after('beli_slug');
        });

        // Aturan lama yang tertanam di kode: promo pembukaan memberi photobooth gratis per paket Deploy.
        DB::table('promos')->where('kode', 'v1-release')->update(['beli_slug' => 'paket-deploy', 'gratis_slug' => 'photobooth']);
    }

    public function down(): void
    {
        Schema::table('promos', function (Blueprint $table) {
            $table->dropColumn(['menu_diskon', 'beli_slug', 'gratis_slug']);
        });
    }
};
