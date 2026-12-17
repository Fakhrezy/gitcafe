<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('gaji', function (Blueprint $table) {
            $table->dropColumn(array_filter(['tunjangan', 'bonus', 'deskripsi'], fn ($c) => Schema::hasColumn('gaji', $c)));
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gaji', function (Blueprint $table) {
            $table->decimal('tunjangan', 15, 0)->default(0)->after('gaji_pokok');
            $table->decimal('bonus', 15, 0)->default(0)->after('tunjangan');
            $table->text('deskripsi')->nullable()->after('bonus');
        });
    }
};
