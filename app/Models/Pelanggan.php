<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pelanggan extends Model
{
    /** Stempel commit history: beli 9 minuman, gratis 1 (product.md §6). */
    public const STEMPEL_PER_REWARD = 9;

    protected $fillable = ['no_hp', 'nama', 'stempel'];

    protected $casts = ['stempel' => 'integer'];

    public function transaksis(): HasMany
    {
        return $this->hasMany(Transaksi::class);
    }

    /** 0812-3456 7890 / +62812... / 62812... -> 081234567890. Null kalau bukan nomor HP. */
    public static function normalisasiNoHp(?string $noHp): ?string
    {
        $digit = preg_replace('/\D/', '', (string) $noHp);
        if (str_starts_with($digit, '62')) {
            $digit = '0' . substr($digit, 2);
        }

        return preg_match('/^08\d{7,12}$/', $digit) ? $digit : null;
    }

    public function getBisaTukarAttribute(): bool
    {
        return $this->stempel >= self::STEMPEL_PER_REWARD;
    }
}
