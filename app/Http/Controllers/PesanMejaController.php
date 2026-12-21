<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Meja;
use App\Models\Promo;
use App\Models\Transaksi;
use chillerlan\QRCode\QRCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Pesan dari meja: QR di tiap meja berisi URL bertanda tangan (signed), jadi meja tidak bisa dikarang.
 * Pembeli bayar ke QRIS kafe; pesanan baru masuk antrian barista setelah kasir menekan "Lunas".
 */
class PesanMejaController extends Controller
{
    public function show(Meja $meja)
    {
        return view('pesan-meja.menu', [
            'meja' => $meja,
            'menuPerKategori' => Menu::perKategori(),
            'promo' => Promo::aktif(),
            'actionUrl' => URL::signedRoute('pesan.store', $meja),
        ]);
    }

    public function store(Request $request, Meja $meja)
    {
        $data = $request->validate([
            'nama_pelanggan' => 'required|string|max:50',
            'items' => 'required|array|min:1|max:30',
            'items.*.menu_id' => 'required|integer|exists:menus,id',
            'items.*.jumlah' => 'required|integer|min:1|max:20',
        ]);

        // Harga selalu diambil dari database, bukan dari browser.
        $menus = Menu::findMany(array_column($data['items'], 'menu_id'))->keyBy('id');
        $items = collect($data['items'])->groupBy('menu_id')->map(fn ($baris, $id) => [
            'id' => $menus[$id]->id,
            'slug' => $menus[$id]->slug,
            'nama' => $menus[$id]->nama_lengkap,
            'kategori' => $menus[$id]->kategori,
            'harga' => $menus[$id]->harga,
            'jumlah' => $baris->sum('jumlah'),
        ])->values()->all();

        $hasil = Transaksi::hitung($items, false, Promo::aktif());

        $transaksi = Transaksi::create([
            'tanggal_transaksi' => now(),
            'pesanan' => Transaksi::pesananDariHitung($hasil),
            'subtotal' => $hasil['subtotal'],
            'diskon_jenis' => $hasil['diskon_jenis'],
            'diskon_persen' => $hasil['diskon_persen'],
            'diskon_nominal' => $hasil['diskon_nominal'],
            'total_transaksi' => $hasil['total'],
            'nama_pelanggan' => $data['nama_pelanggan'],
            'meja' => $meja->nama,
            'metode_bayar' => 'qris',
            'status' => 'bayar',
        ]);

        return redirect(URL::signedRoute('pesan.status', $transaksi));
    }

    public function status(Transaksi $transaksi)
    {
        return view('pesan-meja.status', [
            'transaksi' => $transaksi,
            'qris' => file_exists(public_path('images/qris.png')) ? asset('images/qris.png') : null,
        ]);
    }

    /** Admin: daftar meja beserta QR-nya, siap cetak. */
    public function qr()
    {
        return view('pesan-meja.qr', ['mejas' => $this->denganQr(Meja::orderBy('id')->get())]);
    }

    /** Admin: halaman cetak, satu meja per kertas. Tanpa {meja} = semua meja. */
    public function cetak(?Meja $meja = null)
    {
        return view('pesan-meja.cetak', ['mejas' => $this->denganQr($meja ? collect([$meja]) : Meja::orderBy('id')->get())]);
    }

    private function denganQr($mejas)
    {
        $qr = new QRCode;

        return $mejas->each(function (Meja $m) use ($qr) {
            $m->url = URL::signedRoute('pesan.show', $m);
            $m->svg = $qr->render($m->url);
        });
    }

    public function simpanMeja(Request $request)
    {
        $data = $request->validate(['nama' => 'required|string|max:30|unique:mejas,nama']);
        Meja::create($data);

        return redirect()->route('meja.qr')->with('success', "{$data['nama']} ditambahkan. Cetak QR-nya di bawah.");
    }

    /** QR meja yang dihapus otomatis tidak berlaku (404); riwayat transaksi tetap menyimpan nama mejanya. */
    public function hapusMeja(Meja $meja)
    {
        $meja->delete();

        return redirect()->route('meja.qr')->with('success', "{$meja->nama} dihapus. Copot stiker QR-nya dari meja.");
    }
}
