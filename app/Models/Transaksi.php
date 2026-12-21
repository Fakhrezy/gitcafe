<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;

class Transaksi extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode_transaksi',
        'tanggal_transaksi',
        'pesanan',
        'total_transaksi',
        'nama_pelanggan',
        'subtotal',
        'diskon_jenis',
        'diskon_persen',
        'diskon_nominal',
        'pelanggan_id',
        'stempel_didapat',
        'stempel_ditukar',
        'meja',
        'metode_bayar',
        'status',
        'barista_id',
        'started_at',
        'completed_at'
    ];

    protected $casts = [
        'tanggal_transaksi' => 'datetime',
        'pesanan' => 'array',
        'total_transaksi' => 'integer',
        'subtotal' => 'integer',
        'diskon_nominal' => 'integer',
        'started_at' => 'datetime',
        'completed_at' => 'datetime'
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($transaksi) {
            if (empty($transaksi->kode_transaksi)) {
                $transaksi->kode_transaksi = self::generateKodeTransaksi();
            }
        });
    }

    // Accessor untuk format tanggal
    public function getFormattedTanggalTransaksiAttribute()
    {
        return $this->tanggal_transaksi->format('d M Y');
    }

    // Accessor untuk format currency
    public function getFormattedTotalAttribute()
    {
        return rupiah($this->total_transaksi);
    }

    // Accessor untuk format currency (backward compatibility)
    public function getFormattedTotalTransaksiAttribute()
    {
        return rupiah($this->total_transaksi);
    }

    // Accessor untuk total items
    public function getTotalItemsAttribute()
    {
        if (!$this->pesanan) return 0;
        return collect($this->pesanan)->sum('jumlah');
    }

    // Method untuk generate kode transaksi
    public static function generateKodeTransaksi()
    {
        $today = Carbon::now()->format('Ymd');
        $lastTransaction = self::whereDate('tanggal_transaksi', Carbon::today())
                              ->orderBy('id', 'desc')
                              ->first();

        $sequence = $lastTransaction ?
            intval(substr($lastTransaction->kode_transaksi, -3)) + 1 : 1;

        return 'TRX' . $today . str_pad($sequence, 3, '0', STR_PAD_LEFT);
    }

    // Method untuk mendapatkan detail pesanan
    public function getDetailPesananAttribute()
    {
        $details = [];
        foreach ($this->pesanan as $item) {
            // Handle both old and new data structure
            if (isset($item['nama_menu']) || isset($item['nama'])) {
                // Nama tersimpan saat transaksi (admin: nama_menu, kasir: nama)
                $details[] = [
                    'nama_menu' => $item['nama_menu'] ?? $item['nama'],
                    'harga' => $item['harga'],
                    'jumlah' => $item['jumlah'],
                    'subtotal' => $item['subtotal']
                ];
            } else {
                // Old structure - fetch from Menu model
                $menu = \App\Models\Menu::find($item['menu_id']);
                $harga = $menu ? $menu->harga : 0;
                $details[] = [
                    'nama_menu' => $menu ? $menu->nama_lengkap : 'Menu tidak ditemukan',
                    'harga' => $harga,
                    'jumlah' => $item['jumlah'],
                    'subtotal' => $harga * $item['jumlah']
                ];
            }
        }
        return $details;
    }

    // Scope untuk filter berdasarkan status
    public function scopeStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    // Scope untuk filter berdasarkan tanggal
    public function scopeTanggal($query, $tanggal)
    {
        return $query->whereDate('tanggal_transaksi', $tanggal);
    }

    /** Transaksi yang benar-benar terjadi: bukan pesanan meja yang belum dibayar atau dibatalkan. */
    public function scopeTerbayar($query)
    {
        return $query->whereNotIn('status', ['bayar', 'batal']);
    }

    /** Baris pesanan yang disimpan, dari hasil hitung(). */
    public static function pesananDariHitung(array $hasil): array
    {
        return array_map(fn ($item) => [
            'menu_id' => $item['id'],
            'slug' => $item['slug'],
            'nama' => $item['nama'],
            'kategori' => $item['kategori'],
            'harga' => $item['harga'],
            'jumlah' => (int) $item['jumlah'],
            'gratis' => $item['gratis'],
            'subtotal' => $item['harga'] * $item['jumlah'],
        ], $hasil['items']);
    }

    /** Status setelah lunas: pesanan yang isinya hanya layanan (photobooth) tidak perlu dibuat barista. */
    public static function statusSetelahBayar(array $pesanan): string
    {
        return collect($pesanan)->every(fn ($i) => in_array($i['kategori'], Menu::KATEGORI_LAYANAN)) ? 'selesai' : 'antri';
    }

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class);
    }

    /**
     * Hitung total satu pesanan (product.md §6). Dipakai untuk pratinjau di kasir dan saat checkout.
     *
     * Urutan: (1) item gratis dipotong dulu: "beli X gratis Y" dari promo aktif, dan 1 minuman
     * termahal bila pelanggan menukar stempel; (2) satu diskon persen, yang potongannya terbesar antara
     * diskon mahasiswa (semua menu) dan promo (semua menu atau menu tertentu); tidak ditumpuk.
     *
     * @param  array<int, array{slug?: string, kategori?: string, harga: int, jumlah: int}>  $items
     */
    public static function hitung(array $items, bool $mahasiswa = false, ?Promo $promo = null, bool $tukarStempel = false): array
    {
        $items = array_values(array_map(fn ($i) => $i + ['gratis' => 0, 'slug' => null, 'kategori' => null], $items));
        $subtotal = array_sum(array_map(fn ($i) => (int) $i['harga'] * (int) $i['jumlah'], $items));
        $qty = fn (callable $cocok) => array_sum(array_map(fn ($i) => $cocok($i) ? (int) $i['jumlah'] : 0, $items));
        $potonganItem = 0;
        $catatan = [];

        // Beli X gratis Y: tiap 1 menu syarat memberi 1 menu hadiah yang ada di keranjang.
        // Kalau X dan Y menu yang sama, artinya beli 1 gratis 1 (tiap 2 porsi, 1 gratis).
        if ($promo?->beli_slug && $promo->gratis_slug) {
            $beli = $qty(fn ($i) => $i['slug'] === $promo->beli_slug);
            $jatah = $promo->beli_slug === $promo->gratis_slug ? intdiv($beli, 2) : $beli;
            foreach ($items as $k => $i) {
                if ($jatah > 0 && $i['slug'] === $promo->gratis_slug) {
                    $gratis = min((int) $i['jumlah'] - $i['gratis'], $jatah);
                    $jatah -= $gratis;
                    $items[$k]['gratis'] += $gratis;
                    $potonganItem += $gratis * (int) $i['harga'];
                    $catatan[] = "{$gratis} " . ($i['nama'] ?? $i['slug']) . " gratis ({$promo->nama})";
                }
            }
        }

        if ($tukarStempel) {
            $termahal = collect($items)
                ->filter(fn ($i) => in_array($i['kategori'], Menu::KATEGORI_MINUMAN) && $i['jumlah'] > $i['gratis'])
                ->sortByDesc('harga')->keys()->first();
            if ($termahal === null) {
                throw new \InvalidArgumentException('Tukar stempel butuh minimal 1 minuman di keranjang.');
            }
            $items[$termahal]['gratis'] += 1;
            $potonganItem += (int) $items[$termahal]['harga'];
            $catatan[] = '1 minuman gratis (commit history)';
        }

        // Satu diskon persen, yang potongannya terbesar: mahasiswa 10% dari semua menu, atau promo
        // dari menu yang kena promo saja. Dihitung dari nilai setelah item gratis.
        $dasar = $subtotal - $potonganItem;
        $nilai = fn (callable $cocok) => array_sum(array_map(fn ($i) => $cocok($i) ? (int) $i['harga'] * ((int) $i['jumlah'] - $i['gratis']) : 0, $items));
        $kandidat = array_filter([
            ['Diskon mahasiswa', $mahasiswa ? 10 : 0, intdiv($dasar * 10, 100)],
            [$promo ? "Promo {$promo->nama}" : null, $promo?->persen ?? 0, $promo ? intdiv($nilai(fn ($i) => $promo->kenaDiskon($i['slug'])) * $promo->persen, 100) : 0],
        ], fn ($d) => $d[1] > 0 && $d[2] > 0);
        usort($kandidat, fn ($a, $b) => $b[2] <=> $a[2]);
        [$jenis, $persen, $potonganPersen] = $kandidat[0] ?? [null, 0, 0];
        if ($jenis) {
            $catatan[] = "{$jenis} {$persen}%";
        }

        // Stempel: tiap minuman yang dibayar, paket dihitung 1 (tiap paket berisi tepat satu minuman).
        $didapat = $qty(fn ($i) => in_array($i['kategori'], [...Menu::KATEGORI_MINUMAN, 'paket'])) - ($tukarStempel ? 1 : 0);

        return [
            'items' => $items,
            'subtotal' => $subtotal,
            'diskon_jenis' => $catatan ? implode(', ', $catatan) : null,
            'diskon_persen' => $persen,
            'diskon_nominal' => $potonganItem + $potonganPersen,
            'total' => $dasar - $potonganPersen,
            'stempel_didapat' => $didapat,
            'stempel_ditukar' => $tukarStempel ? Pelanggan::STEMPEL_PER_REWARD : 0,
        ];
    }

    // Relationship dengan User (barista)
    public function barista()
    {
        return $this->belongsTo(User::class, 'barista_id');
    }
}
