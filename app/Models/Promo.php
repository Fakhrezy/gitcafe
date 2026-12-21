<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Promo extends Model
{
    protected $fillable = ['nama', 'persen', 'menu_diskon', 'beli_slug', 'gratis_slug', 'mulai', 'selesai'];

    protected $casts = [
        'mulai' => 'date',
        'selesai' => 'date',
        'persen' => 'integer',
        'menu_diskon' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (Promo $promo) {
            $promo->kode = $promo->kode ?: Str::slug($promo->nama) . '-' . Str::lower(Str::random(4));
        });
    }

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

    /** Apakah diskon persen promo ini berlaku untuk menu dengan slug ini (kosong = semua menu). */
    public function kenaDiskon(?string $slug): bool
    {
        return empty($this->menu_diskon) || in_array($slug, $this->menu_diskon, true);
    }

    /** "diskon 30% semua menu dan beli Deploy gratis Photobooth", untuk kasir, pembeli, dan admin. */
    public function getDeskripsiAttribute(): string
    {
        $nama = Menu::whereIn('slug', array_filter([...($this->menu_diskon ?? []), $this->beli_slug, $this->gratis_slug]))->pluck('nama', 'slug');
        $bagian = [];

        if ($this->persen) {
            $bagian[] = "diskon {$this->persen}% " . (empty($this->menu_diskon)
                ? 'semua menu'
                : 'untuk ' . collect($this->menu_diskon)->map(fn ($s) => $nama[$s] ?? $s)->join(', ', ' dan '));
        }
        if ($this->beli_slug && $this->gratis_slug) {
            $bagian[] = $this->beli_slug === $this->gratis_slug
                ? 'beli 1 ' . ($nama[$this->beli_slug] ?? $this->beli_slug) . ' gratis 1'
                : 'beli ' . ($nama[$this->beli_slug] ?? $this->beli_slug) . ' gratis ' . ($nama[$this->gratis_slug] ?? $this->gratis_slug);
        }

        return implode(' + ', $bagian);
    }
}
