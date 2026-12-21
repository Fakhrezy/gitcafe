<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Promo;
use Illuminate\Http\Request;

class PromoController extends Controller
{
    public function index()
    {
        return view('promo.index', ['promos' => Promo::orderBy('id')->get()]);
    }

    public function create()
    {
        return view('promo.edit', ['promo' => new Promo, 'menuPerKategori' => Menu::perKategori()]);
    }

    public function store(Request $request)
    {
        $promo = Promo::create($this->validasi($request));

        return redirect()->route('promo.index')->with('success', "Promo {$promo->nama} ditambahkan.");
    }

    public function edit(Promo $promo)
    {
        return view('promo.edit', ['promo' => $promo, 'menuPerKategori' => Menu::perKategori()]);
    }

    public function update(Request $request, Promo $promo)
    {
        $promo->update($this->validasi($request));

        return redirect()->route('promo.index')->with('success', "Promo {$promo->nama} disimpan.");
    }

    /** Riwayat transaksi tidak terpengaruh: tiap transaksi menyimpan teks diskonnya sendiri. */
    public function destroy(Promo $promo)
    {
        $promo->delete();

        return redirect()->route('promo.index')->with('success', "Promo {$promo->nama} dihapus.");
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'nama' => 'required|string|max:100',
            'persen' => 'required|integer|min:0|max:100',
            'menu_diskon' => 'nullable|array',
            'menu_diskon.*' => 'string|exists:menus,slug',
            'beli_slug' => 'nullable|required_with:gratis_slug|exists:menus,slug',
            'gratis_slug' => 'nullable|required_with:beli_slug|exists:menus,slug',
            'mulai' => 'nullable|date|required_with:selesai',
            'selesai' => 'nullable|date|required_with:mulai|after_or_equal:mulai',
        ], [
            'beli_slug.required_with' => 'Pilih menu yang harus dibeli.',
            'gratis_slug.required_with' => 'Pilih menu yang digratiskan.',
        ]);

        if (! $data['persen'] && empty($data['beli_slug'])) {
            back()->withInput()->withErrors(['persen' => 'Isi diskon persen, atau atur "beli X gratis Y". Promo tanpa keduanya tidak berpengaruh.'])->throwResponse();
        }

        // Kosong = diskon untuk semua menu.
        $data['menu_diskon'] = array_values($data['menu_diskon'] ?? []) ?: null;

        return $data;
    }
}
