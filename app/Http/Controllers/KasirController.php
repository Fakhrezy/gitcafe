<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Pelanggan;
use App\Models\Promo;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class KasirController extends Controller
{
    public function dashboard()
    {
        $user = Auth::user();

        // Data untuk dashboard kasir
        $totalTransaksiHari = Transaksi::terbayar()->whereDate('created_at', today())->count();
        $menungguBayar = Transaksi::where('status', 'bayar')->oldest('id')->get();
        $totalPendapatanHari = Transaksi::whereDate('created_at', today())
            ->where('status', 'selesai')
            ->sum('total_transaksi');

        $transaksiTerbaru = Transaksi::whereDate('created_at', today())
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        // Ambil semua menu untuk POS
        $menuTersedia = Menu::all();
        $menuPerKategori = Menu::perKategori();
        $promo = Promo::aktif();

        return view('kasir.dashboard', compact(
            'user',
            'totalTransaksiHari',
            'totalPendapatanHari',
            'transaksiTerbaru',
            'menungguBayar',
            'menuTersedia',
            'menuPerKategori',
            'promo'
        ));
    }

    public function addToCart(Request $request)
    {
        $request->validate([
            'menu_id' => 'required|exists:menus,id',
            'jumlah' => 'required|integer|min:1'
        ]);

        $menu = Menu::find($request->menu_id);
        $jumlah = $request->jumlah;

        // Simpan cart dalam session
        $cart = session()->get('cart', []);

        if(isset($cart[$request->menu_id])) {
            $cart[$request->menu_id]['jumlah'] += $jumlah;
            $cart[$request->menu_id]['subtotal'] = $cart[$request->menu_id]['jumlah'] * $menu->harga;
        } else {
            $cart[$request->menu_id] = [
                'id' => $menu->id,
                'slug' => $menu->slug,
                'nama' => $menu->nama_lengkap,
                'kategori' => $menu->kategori,
                'harga' => $menu->harga,
                'jumlah' => $jumlah,
                'subtotal' => $menu->harga * $jumlah,
                'gambar' => $menu->gambar
            ];
        }

        session()->put('cart', $cart);

        return response()->json([
            'success' => true,
            'message' => 'Menu berhasil ditambahkan ke keranjang',
            'cart_count' => count($cart),
            'cart_total' => array_sum(array_column($cart, 'subtotal'))
        ]);
    }

    public function removeFromCart(Request $request)
    {
        $request->validate([
            'menu_id' => 'required'
        ]);

        $cart = session()->get('cart', []);

        if(isset($cart[$request->menu_id])) {
            unset($cart[$request->menu_id]);
            session()->put('cart', $cart);
        }

        return response()->json([
            'success' => true,
            'message' => 'Menu berhasil dihapus dari keranjang',
            'cart_count' => count($cart),
            'cart_total' => array_sum(array_column($cart, 'subtotal'))
        ]);
    }

    public function updateCart(Request $request)
    {
        $request->validate([
            'menu_id' => 'required',
            'jumlah' => 'required|integer|min:1'
        ]);

        $cart = session()->get('cart', []);
        $menu = Menu::find($request->menu_id);

        if(isset($cart[$request->menu_id])) {
            $cart[$request->menu_id]['jumlah'] = $request->jumlah;
            $cart[$request->menu_id]['subtotal'] = $request->jumlah * $menu->harga;
            session()->put('cart', $cart);
        }

        return response()->json([
            'success' => true,
            'message' => 'Keranjang berhasil diupdate',
            'cart_count' => count($cart),
            'cart_total' => array_sum(array_column($cart, 'subtotal'))
        ]);
    }

    public function clearCart()
    {
        session()->forget('cart');

        return response()->json([
            'success' => true,
            'message' => 'Keranjang berhasil dikosongkan'
        ]);
    }

    /** Rincian total keranjang saat ini (pratinjau di layar kasir). */
    public function hitung(Request $request)
    {
        $opsi = $this->opsiCheckout($request);
        $cart = session()->get('cart', []);
        $promo = Promo::aktif();

        try {
            $hasil = Transaksi::hitung(array_values($cart), $opsi['mahasiswa'], $promo, $opsi['tukar_stempel']);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['success' => true, 'promo' => $promo?->only('nama', 'persen')] + $hasil);
    }

    /** Cari pelanggan commit history lewat no. HP, beserta riwayat stempelnya. */
    public function pelanggan(Request $request)
    {
        $noHp = Pelanggan::normalisasiNoHp($request->query('no_hp'));
        if (! $noHp) {
            return response()->json(['success' => false, 'message' => 'Nomor HP tidak valid. Contoh: 081234567890'], 422);
        }

        $pelanggan = Pelanggan::where('no_hp', $noHp)->first();

        return response()->json([
            'success' => true,
            'terdaftar' => (bool) $pelanggan,
            'no_hp' => $noHp,
            'nama' => $pelanggan?->nama,
            'stempel' => $pelanggan?->stempel ?? 0,
            'per_reward' => Pelanggan::STEMPEL_PER_REWARD,
            'bisa_tukar' => $pelanggan?->bisa_tukar ?? false,
            'log' => $pelanggan ? $pelanggan->transaksis()
                ->where(fn ($q) => $q->where('stempel_didapat', '>', 0)->orWhere('stempel_ditukar', '>', 0))
                ->latest('id')->take(5)->get()
                ->map(fn ($t) => [
                    'kode' => $t->kode_transaksi,
                    'tanggal' => $t->created_at->timezone('Asia/Jakarta')->format('d M Y H:i'),
                    'didapat' => $t->stempel_didapat,
                    'ditukar' => $t->stempel_ditukar,
                ]) : [],
        ]);
    }

    public function checkout(Request $request)
    {
        $cart = session()->get('cart', []);

        if (empty($cart)) {
            return response()->json([
                'success' => false,
                'message' => 'Keranjang kosong'
            ], 400);
        }

        $opsi = $this->opsiCheckout($request);
        $noHp = Pelanggan::normalisasiNoHp($request->input('no_hp'));
        if ($request->filled('no_hp') && ! $noHp) {
            return response()->json(['success' => false, 'message' => 'Nomor HP tidak valid. Contoh: 081234567890'], 422);
        }

        try {
            $transaksi = DB::transaction(function () use ($request, $cart, $opsi, $noHp) {
                $pelanggan = null;
                if ($noHp) {
                    Pelanggan::firstOrCreate(['no_hp' => $noHp], ['nama' => $request->input('nama_pelanggan')]);
                    $pelanggan = Pelanggan::where('no_hp', $noHp)->lockForUpdate()->first();
                }

                if ($opsi['tukar_stempel'] && ! $pelanggan?->bisa_tukar) {
                    throw new \InvalidArgumentException('Stempel belum cukup untuk ditukar (butuh ' . Pelanggan::STEMPEL_PER_REWARD . ').');
                }

                $hasil = Transaksi::hitung(array_values($cart), $opsi['mahasiswa'], Promo::aktif(), $opsi['tukar_stempel']);

                $pesanan = Transaksi::pesananDariHitung($hasil);

                $transaksi = Transaksi::create([
                    'tanggal_transaksi' => now(),
                    'pesanan' => $pesanan,
                    'subtotal' => $hasil['subtotal'],
                    'diskon_jenis' => $hasil['diskon_jenis'],
                    'diskon_persen' => $hasil['diskon_persen'],
                    'diskon_nominal' => $hasil['diskon_nominal'],
                    'total_transaksi' => $hasil['total'],
                    'nama_pelanggan' => $request->input('nama_pelanggan') ?: $pelanggan?->nama,
                    'pelanggan_id' => $pelanggan?->id,
                    'stempel_didapat' => $pelanggan ? $hasil['stempel_didapat'] : 0,
                    'stempel_ditukar' => $pelanggan ? $hasil['stempel_ditukar'] : 0,
                    'metode_bayar' => 'tunai',
                    'status' => Transaksi::statusSetelahBayar($pesanan),
                ]);

                if ($pelanggan) {
                    $pelanggan->stempel += $transaksi->stempel_didapat - $transaksi->stempel_ditukar;
                    $pelanggan->nama = $pelanggan->nama ?: $request->input('nama_pelanggan');
                    $pelanggan->save();
                }

                return $transaksi;
            });
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        // Clear cart setelah checkout
        session()->forget('cart');

        return response()->json([
            'success' => true,
            'message' => 'Transaksi berhasil disimpan',
            'kode_transaksi' => $transaksi->kode_transaksi,
            'total' => $transaksi->total_transaksi,
            'struk_url' => route('kasir.struk', $transaksi),
        ]);
    }

    /** Pesanan meja: kasir sudah melihat dana QRIS masuk, pesanan diteruskan ke barista. */
    public function lunas(Transaksi $transaksi)
    {
        abort_unless($transaksi->status === 'bayar', 422, 'Pesanan ini tidak menunggu pembayaran.');
        $transaksi->update(['status' => Transaksi::statusSetelahBayar($transaksi->pesanan)]);

        return back()->with('success', "Pesanan {$transaksi->kode_transaksi} ({$transaksi->meja}) lunas, masuk antrian.");
    }

    public function batal(Transaksi $transaksi)
    {
        abort_unless($transaksi->status === 'bayar', 422, 'Pesanan ini tidak menunggu pembayaran.');
        $transaksi->update(['status' => 'batal']);

        return back()->with('success', "Pesanan {$transaksi->kode_transaksi} dibatalkan.");
    }

    /** Struk gaya terminal, siap dicetak. */
    public function struk(Transaksi $transaksi)
    {
        return view('kasir.struk', ['transaksi' => $transaksi->load('pelanggan')]);
    }

    private function opsiCheckout(Request $request): array
    {
        $request->validate([
            'mahasiswa' => 'sometimes|boolean',
            'tukar_stempel' => 'sometimes|boolean',
            'nama_pelanggan' => 'nullable|string|max:100',
        ]);

        return [
            'mahasiswa' => $request->boolean('mahasiswa'),
            'tukar_stempel' => $request->boolean('tukar_stempel'),
        ];
    }
}
