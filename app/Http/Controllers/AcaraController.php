<?php

namespace App\Http\Controllers;

use App\Models\Acara;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AcaraController extends Controller
{
    public function index()
    {
        return view('acara.index', [
            'mendatang' => Acara::mendatang()->get(),
            'lalu' => Acara::where('mulai', '<', now()->startOfDay())->latest('mulai')->take(10)->get(),
        ]);
    }

    public function create()
    {
        // Saran: Jumat berikutnya 19.00, jenis bergantian dari acara terakhir.
        $terakhir = Acara::latest('mulai')->first();
        $acara = new Acara([
            'mulai' => now()->next('Friday')->setTime(19, 0),
            'jenis' => $terakhir?->jenis === 'ngoding-bareng' ? 'design-critique' : 'ngoding-bareng',
        ]);

        return view('acara.form', compact('acara'));
    }

    public function store(Request $request)
    {
        Acara::create($this->valid($request));

        return redirect()->route('acara.index')->with('success', 'Acara ditambahkan.');
    }

    public function edit(Acara $acara)
    {
        return view('acara.form', compact('acara'));
    }

    public function update(Request $request, Acara $acara)
    {
        $acara->update($this->valid($request));

        return redirect()->route('acara.index')->with('success', 'Acara disimpan.');
    }

    public function destroy(Acara $acara)
    {
        $acara->delete();

        return redirect()->route('acara.index')->with('success', 'Acara dihapus.');
    }

    private function valid(Request $request): array
    {
        return $request->validate([
            'jenis' => ['required', Rule::in(array_keys(Acara::JENIS))],
            'judul' => 'required|string|max:150',
            'mulai' => 'required|date',
            'deskripsi' => 'nullable|string|max:1000',
        ]);
    }
}
