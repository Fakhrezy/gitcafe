<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Menu extends Model
{
    /** Kategori menu gitcafe (product.md §5): slug => label. */
    public const KATEGORI = [
        'espresso' => 'Espresso based',
        'manual-brew' => 'Manual brew',
        'kopi-tradisional' => 'Kopi tradisional',
        'non-kopi' => 'Non-kopi',
        'kue' => 'Kue',
        'gorengan' => 'Gorengan',
        'paket' => 'Paket',
        'layanan' => 'Layanan',
    ];

    /** Kategori yang dihitung sebagai minuman (stempel loyalitas commit history). */
    public const KATEGORI_MINUMAN = ['espresso', 'manual-brew', 'kopi-tradisional', 'non-kopi'];

    /** Kategori yang tidak dibuat barista (photobooth). */
    public const KATEGORI_LAYANAN = ['layanan'];

    protected $fillable = [
        'slug',
        'nama',
        'nama_asli',
        'resep',
        'harga',
        'kategori',
        'gambar',
        'deskripsi',
    ];

    protected $casts = [
        'harga' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (Menu $menu) {
            $menu->slug = $menu->slug ?: Str::slug($menu->nama);
        });
    }

    /** "Hello World — Kopi susu gula aren": nama tema selalu bersama nama asli (§5). */
    public function getNamaLengkapAttribute(): string
    {
        return $this->nama_asli ? "{$this->nama} — {$this->nama_asli}" : $this->nama;
    }

    public function getKategoriLabelAttribute(): string
    {
        return self::KATEGORI[$this->kategori] ?? ucfirst((string) $this->kategori);
    }

    public function getFormattedHargaAttribute(): string
    {
        return rupiah($this->harga);
    }

    /** Semua menu dikelompokkan per kategori, urut sesuai Menu::KATEGORI. */
    public static function perKategori(): \Illuminate\Support\Collection
    {
        return static::orderBy('id')->get()->groupBy('kategori')
            ->sortBy(fn ($menus, $kategori) => array_search($kategori, array_keys(self::KATEGORI)));
    }

    public function scopeKategori($query, $kategori)
    {
        return $query->where('kategori', $kategori);
    }
}
