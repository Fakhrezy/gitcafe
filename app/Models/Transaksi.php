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

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class);
    }

    /**
     * Hitung total satu pesanan (product.md §6). Dipakai untuk pratinjau di kasir dan saat checkout.
     *
     * Urutan: (1) item gratis dipotong dulu: photobooth gratis per paket Deploy selama promo, dan
     * 1 minuman termahal bila pelanggan menukar stempel; (2) satu diskon persen, yang terbesar antara
     * diskon mahasiswa dan promo (tidak ditumpuk).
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

        if ($promo) {
            $deploy = $qty(fn ($i) => $i['slug'] === 'paket-deploy');
            foreach ($items as $k => $i) {
                if ($i['slug'] === 'photobooth' && $deploy > 0) {
                    $gratis = min((int) $i['jumlah'], $deploy);
                    $items[$k]['gratis'] += $gratis;
                    $potonganItem += $gratis * (int) $i['harga'];
                    $catatan[] = "{$gratis} photobooth gratis ({$promo->nama})";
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

        $dasar = $subtotal - $potonganItem;
        $kandidat = array_filter([['Diskon mahasiswa', $mahasiswa ? 10 : 0], [$promo ? "Promo {$promo->nama}" : null, $promo?->persen ?? 0]], fn ($d) => $d[1] > 0);
        usort($kandidat, fn ($a, $b) => $b[1] <=> $a[1]);
        [$jenis, $persen] = $kandidat[0] ?? [null, 0];
        $potonganPersen = intdiv($dasar * $persen, 100);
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
