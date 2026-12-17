<?php

namespace App\Http\Controllers;

use App\Models\Promo;
use Illuminate\Http\Request;

class PromoController extends Controller
{
    public function index()
    {
        return view('promo.index', ['promos' => Promo::orderBy('id')->get()]);
    }

    public function edit(Promo $promo)
    {
        return view('promo.edit', compact('promo'));
    }

    public function update(Request $request, Promo $promo)
    {
        $promo->update($request->validate([
            'nama' => 'required|string|max:100',
            'persen' => 'required|integer|min:1|max:100',
            'mulai' => 'nullable|date|required_with:selesai',
            'selesai' => 'nullable|date|required_with:mulai|after_or_equal:mulai',
        ]));

        return redirect()->route('promo.index')->with('success', "Promo {$promo->nama} disimpan.");
    }
}
