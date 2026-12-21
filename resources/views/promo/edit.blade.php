@php
    $baru = ! $promo->exists;
    $input = 'w-full h-11 px-3 text-gray-900 bg-white border border-gray-300 rounded-xl dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-blue-500 focus:border-blue-500';
    $dipilih = old('menu_diskon', $promo->menu_diskon ?? []);
@endphp
<x-admin-layout>
    <x-slot name="header">{{ $baru ? 'Tambah promo' : 'Atur promo' }}</x-slot>

    <div class="max-w-3xl p-4 sm:p-6">
        <form method="POST" action="{{ $baru ? route('promo.store') : route('promo.update', $promo) }}" class="space-y-6"
              x-data="{ semua: {{ $dipilih ? 'false' : 'true' }} }">
            @csrf
            @unless($baru) @method('PUT') @endunless

            {{-- Dasar --}}
            <section class="p-5 space-y-4 bg-white border border-gray-200 shadow-sm sm:p-6 rounded-card dark:bg-gray-800 dark:border-gray-700">
                <div>
                    <label for="nama" class="block mb-1 text-sm font-medium text-gray-700 dark:text-gray-300">Nama promo</label>
                    <input id="nama" name="nama" required maxlength="100" value="{{ old('nama', $promo->nama) }}" placeholder="Contoh: Promo Natal" class="{{ $input }}">
                    @error('nama')<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="mulai" class="block mb-1 text-sm font-medium text-gray-700 dark:text-gray-300">Mulai</label>
                        <input id="mulai" name="mulai" type="date" value="{{ old('mulai', $promo->mulai?->toDateString()) }}" class="{{ $input }}">
                        @error('mulai')<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="selesai" class="block mb-1 text-sm font-medium text-gray-700 dark:text-gray-300">Selesai</label>
                        <input id="selesai" name="selesai" type="date" value="{{ old('selesai', $promo->selesai?->toDateString()) }}" class="{{ $input }}">
                        @error('selesai')<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                    </div>
                </div>
                <p class="text-sm text-gray-600 dark:text-gray-400">Kosongkan kedua tanggal untuk menonaktifkan promo. Jam mengikuti WIB.</p>
            </section>

            {{-- Diskon persen --}}
            <section class="p-5 space-y-4 bg-white border border-gray-200 shadow-sm sm:p-6 rounded-card dark:bg-gray-800 dark:border-gray-700">
                <div>
                    <h2 class="font-semibold text-gray-900 dark:text-gray-100">Diskon persen</h2>
                    <p class="text-sm text-gray-600 dark:text-gray-400">Isi 0 kalau promo ini hanya "beli X gratis Y". Tidak ditumpuk dengan diskon mahasiswa: yang potongannya lebih besar yang dipakai.</p>
                </div>
                <div class="max-w-[10rem]">
                    <label for="persen" class="block mb-1 text-sm font-medium text-gray-700 dark:text-gray-300">Diskon (%)</label>
                    <input id="persen" name="persen" type="number" min="0" max="100" required value="{{ old('persen', $promo->persen ?? 0) }}" class="{{ $input }}">
                    @error('persen')<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                </div>

                <fieldset>
                    <legend class="mb-2 text-sm font-medium text-gray-700 dark:text-gray-300">Berlaku untuk</legend>
                    <div class="flex flex-wrap gap-4 text-sm text-gray-900 dark:text-gray-100">
                        <label class="flex items-center gap-2"><input type="radio" value="true" x-model.boolean="semua" class="text-blue-600 border-gray-300 focus:ring-blue-500"> Semua menu</label>
                        <label class="flex items-center gap-2"><input type="radio" value="false" x-model.boolean="semua" class="text-blue-600 border-gray-300 focus:ring-blue-500"> Menu tertentu</label>
                    </div>
                    @error('menu_diskon.*')<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror

                    <div x-show="!semua" x-cloak class="mt-4 space-y-4">
                        @foreach($menuPerKategori as $kategori => $menus)
                            <div>
                                <p class="mb-2 text-xs font-semibold tracking-wide text-gray-500 uppercase dark:text-gray-400">{{ \App\Models\Menu::KATEGORI[$kategori] ?? $kategori }}</p>
                                <div class="grid gap-2 sm:grid-cols-2">
                                    @foreach($menus as $menu)
                                        <label class="flex items-center gap-3 p-2.5 text-sm border border-gray-200 rounded-xl dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700/50 has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50 dark:has-[:checked]:bg-blue-900/20">
                                            <input type="checkbox" name="menu_diskon[]" value="{{ $menu->slug }}" :disabled="semua" @checked(in_array($menu->slug, $dipilih))
                                                   class="text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                                            <span class="flex-1 min-w-0 text-gray-900 truncate dark:text-gray-100">{{ $menu->nama }}</span>
                                            <span class="font-mono text-xs text-gray-500 dark:text-gray-400">{{ rupiah($menu->harga) }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </fieldset>
            </section>

            {{-- Beli X gratis Y --}}
            <section class="p-5 space-y-4 bg-white border border-gray-200 shadow-sm sm:p-6 rounded-card dark:bg-gray-800 dark:border-gray-700">
                <div>
                    <h2 class="font-semibold text-gray-900 dark:text-gray-100">Beli X gratis Y <span class="font-normal text-gray-500">(opsional)</span></h2>
                    <p class="text-sm text-gray-600 dark:text-gray-400">Tiap 1 menu yang dibeli memberi 1 menu gratis, kalau menu gratisnya ada di pesanan. Pilih menu yang sama untuk "beli 1 gratis 1".</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach(['beli_slug' => 'Beli', 'gratis_slug' => 'Gratis'] as $field => $label)
                        <div>
                            <label for="{{ $field }}" class="block mb-1 text-sm font-medium text-gray-700 dark:text-gray-300">{{ $label }}</label>
                            <select id="{{ $field }}" name="{{ $field }}" class="{{ $input }}">
                                <option value="">— Tidak ada —</option>
                                @foreach($menuPerKategori as $kategori => $menus)
                                    <optgroup label="{{ \App\Models\Menu::KATEGORI[$kategori] ?? $kategori }}">
                                        @foreach($menus as $menu)
                                            <option value="{{ $menu->slug }}" @selected(old($field, $promo->$field) === $menu->slug)>{{ $menu->nama }} · {{ rupiah($menu->harga) }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            @error($field)<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
            </section>

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <a href="{{ route('promo.index') }}" class="px-5 py-2.5 font-medium text-center text-gray-700 bg-gray-100 rounded-xl dark:bg-gray-700 dark:text-gray-200 hover:bg-gray-200 dark:hover:bg-gray-600">Batal</a>
                <button type="submit" class="px-5 py-2.5 font-semibold text-white bg-blue-600 rounded-xl hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">{{ $baru ? 'Tambah promo' : 'Simpan promo' }}</button>
            </div>
        </form>
    </div>
</x-admin-layout>
