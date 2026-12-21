<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Transaksi;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** Laporan penjualan vs angka kunci product.md §7. */
class LaporanController extends Controller
{
    public const TITIK_IMPAS_PER_HARI = 25;
    public const TARGET_RATA_RATA = 28000;

    /** Kelompok pendapatan dan target porsinya (§7 Revenue Streams). */
    public const KELOMPOK = [
        'minuman' => ['label' => 'Minuman', 'target' => 55],
        'kue-gorengan' => ['label' => 'Kue & gorengan', 'target' => 30],
        'photobooth' => ['label' => 'Photobooth', 'target' => 10],
        'lainnya' => ['label' => 'Paket & lainnya', 'target' => 5],
    ];

    public function index(Request $request)
    {
        $request->validate(['dari' => 'nullable|date', 'sampai' => 'nullable|date|after_or_equal:dari']);
        $hariIni = CarbonImmutable::now('Asia/Jakarta');
        $dari = CarbonImmutable::parse($request->input('dari', $hariIni->startOfMonth()), 'Asia/Jakarta')->startOfDay();
        $sampai = CarbonImmutable::parse($request->input('sampai', $hariIni), 'Asia/Jakarta')->endOfDay();

        // ponytail: dihitung di PHP dari semua transaksi periode; cukup untuk satu kafe.
        // Pindah ke agregasi SQL kalau satu periode sudah puluhan ribu transaksi.
        $transaksis = Transaksi::terbayar()->whereBetween('tanggal_transaksi', [$dari->toDateString(), $sampai->toDateString()])->get();

        return view('laporan.index', ['dari' => $dari, 'sampai' => $sampai] + self::ringkas($transaksis, $dari, $sampai));
    }

    public static function ringkas($transaksis, CarbonImmutable $dari, CarbonImmutable $sampai): array
    {
        $kategoriMenu = Menu::pluck('kategori', 'id');
        $kelompok = array_fill_keys(array_keys(self::KELOMPOK), 0);
        $photobooth = ['sesi' => 0, 'gratis' => 0];

        foreach ($transaksis as $t) {
            foreach ($t->pesanan ?? [] as $item) {
                $kategori = $item['kategori'] ?? $kategoriMenu[$item['menu_id'] ?? null] ?? null;
                $jumlah = (int) ($item['jumlah'] ?? 0);
                $gratis = (int) ($item['gratis'] ?? 0);
                // Nilai item setelah item gratis, sebelum diskon persen.
                $nilai = (int) ($item['harga'] ?? 0) * ($jumlah - $gratis);

                $kunci = match (true) {
                    in_array($kategori, Menu::KATEGORI_MINUMAN) => 'minuman',
                    in_array($kategori, ['kue', 'gorengan']) => 'kue-gorengan',
                    in_array($kategori, Menu::KATEGORI_LAYANAN) => 'photobooth',
                    default => 'lainnya',
                };
                $kelompok[$kunci] += $nilai;

                if (in_array($kategori, Menu::KATEGORI_LAYANAN)) {
                    $photobooth['sesi'] += $jumlah;
                    $photobooth['gratis'] += $gratis;
                }
            }
        }

        $totalKelompok = array_sum($kelompok) ?: 1;
        $porsi = collect(self::KELOMPOK)->map(fn ($k, $kunci) => $k + [
            'nilai' => $kelompok[$kunci],
            'persen' => round($kelompok[$kunci] / $totalKelompok * 100, 1),
        ]);

        // Hari yang sudah berjalan dalam periode (tidak menghitung hari mendatang).
        $akhir = $sampai->min(CarbonImmutable::now('Asia/Jakarta')->endOfDay());
        $hari = collect();
        for ($d = $dari; $d <= $akhir; $d = $d->addDay()) {
            $hari[$d->toDateString()] = ['tanggal' => $d, 'jumlah' => 0, 'total' => 0];
        }
        foreach ($transaksis as $t) {
            $k = $t->tanggal_transaksi->toDateString();
            if ($hari->has($k)) {
                $hari[$k] = ['jumlah' => $hari[$k]['jumlah'] + 1, 'total' => $hari[$k]['total'] + $t->total_transaksi] + $hari[$k];
            }
        }

        $jumlah = $transaksis->count();
        $total = (int) $transaksis->sum('total_transaksi');

        return [
            'total' => $total,
            'jumlah' => $jumlah,
            'rataRata' => $jumlah ? intdiv($total, $jumlah) : 0,
            'rataPerHari' => $hari->count() ? round($jumlah / $hari->count(), 1) : 0,
            'hariImpas' => $hari->where('jumlah', '>=', self::TITIK_IMPAS_PER_HARI)->count(),
            'hari' => $hari->reverse()->values(),
            'porsi' => $porsi,
            'photobooth' => $photobooth,
        ];
    }
}
