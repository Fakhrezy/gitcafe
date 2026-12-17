<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Acara extends Model
{
    /** Acara bergantian tiap Jumat malam (product.md §6). */
    public const JENIS = [
        'ngoding-bareng' => 'ngoding bareng',
        'design-critique' => 'design critique night',
    ];

    protected $fillable = ['jenis', 'judul', 'mulai', 'deskripsi'];

    protected $casts = ['mulai' => 'datetime'];

    public function scopeMendatang($query)
    {
        return $query->where('mulai', '>=', now()->startOfDay())->orderBy('mulai');
    }

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }
}
