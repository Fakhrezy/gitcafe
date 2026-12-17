<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Promo extends Model
{
    protected $fillable = ['nama', 'persen', 'mulai', 'selesai'];

    protected $casts = [
        'mulai' => 'date',
        'selesai' => 'date',
        'persen' => 'integer',
    ];

    /** Promo yang berlaku hari ini (WIB), persen terbesar dulu. */
    public static function aktif(): ?self
    {
        $hariIni = now('Asia/Jakarta')->toDateString();

        return static::whereDate('mulai', '<=', $hariIni)
            ->whereDate('selesai', '>=', $hariIni)
            ->orderByDesc('persen')
            ->first();
    }

    public function getBerlakuAttribute(): bool
    {
        return static::aktif()?->is($this) ?? false;
    }
}
