<x-admin-layout>
    <x-slot name="header">QR Meja</x-slot>

    <div class="p-4 space-y-6 sm:p-6">
        {{-- Ringkasan + tambah meja --}}
        <section class="grid gap-4 lg:grid-cols-3">
            <div class="flex items-center gap-4 p-5 bg-white border border-gray-200 shadow-sm rounded-card dark:bg-gray-800 dark:border-gray-700">
                <div class="flex items-center justify-center w-12 h-12 rounded-2xl bg-gc-accent/15 text-gc-accent shrink-0">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="5" height="5" x="3" y="3" rx="1"/><rect width="5" height="5" x="16" y="3" rx="1"/><rect width="5" height="5" x="3" y="16" rx="1"/><path d="M21 16h-3a2 2 0 0 0-2 2v3"/><path d="M21 21v.01"/><path d="M12 7v3a2 2 0 0 1-2 2H7"/><path d="M12 16v.01"/><path d="M16 12h1"/></svg>
                </div>
                <div>
                    <p class="text-3xl font-bold text-gray-900 dark:text-gray-100">{{ $mejas->count() }}</p>
                    <p class="text-sm text-gray-600 dark:text-gray-400">Meja dengan QR pesan</p>
                </div>
                @if($mejas->isNotEmpty())
                    <a href="{{ route('meja.cetak') }}" target="_blank"
                       class="inline-flex items-center gap-2 px-3 py-2 ml-auto text-sm font-medium text-gray-700 border border-gray-300 rounded-xl dark:text-gray-200 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/><rect x="6" y="14" width="12" height="8" rx="1"/></svg>
                        Cetak semua
                    </a>
                @endif
            </div>

            <form method="POST" action="{{ route('meja.store') }}"
                  class="p-5 bg-white border border-gray-200 shadow-sm rounded-card dark:bg-gray-800 dark:border-gray-700 lg:col-span-2">
                @csrf
                <label for="nama" class="block mb-2 text-sm font-semibold text-gray-900 dark:text-gray-100">Tambah meja baru</label>
                <div class="flex flex-col gap-3 sm:flex-row">
                    <input id="nama" name="nama" required maxlength="30" value="{{ old('nama') }}" placeholder="Contoh: Meja 11, Teras A, VIP"
                           class="flex-1 h-11 px-4 text-gray-900 bg-white border-gray-300 rounded-xl dark:bg-gray-900 dark:text-gray-100 dark:border-gray-600 focus:border-blue-500 focus:ring-2 focus:ring-blue-500">
                    <button type="submit" class="inline-flex items-center justify-center gap-2 px-5 font-semibold text-white bg-blue-600 h-11 rounded-xl hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                        Tambah
                    </button>
                </div>
                @error('nama')<p class="mt-2 text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>@enderror
            </form>
        </section>

        {{-- Kartu QR per meja --}}
        @if($mejas->isEmpty())
            <div class="flex flex-col items-center p-10 text-center bg-white border-2 border-gray-300 border-dashed rounded-card dark:bg-gray-800 dark:border-gray-600">
                <p class="text-lg font-semibold text-gray-900 dark:text-gray-100">Belum ada meja</p>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Tambahkan meja pertama lewat form di atas, lalu cetak QR-nya.</p>
            </div>
        @else
            <ul class="grid grid-cols-1 gap-4 min-[420px]:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
                @foreach($mejas as $m)
                    <li class="flex flex-col overflow-hidden transition bg-white border border-gray-200 shadow-sm rounded-card dark:bg-gray-800 dark:border-gray-700 hover:shadow-md hover:-translate-y-0.5 motion-reduce:transition-none motion-reduce:hover:translate-y-0">
                        <div class="p-5 pb-3">
                            <div class="p-3 bg-white rounded-2xl ring-1 ring-gray-200 dark:ring-0">
                                <img src="{{ $m->svg }}" alt="QR pesan {{ $m->nama }}" class="w-full aspect-square">
                            </div>
                            <h3 class="mt-4 text-lg font-bold text-center text-gray-900 truncate dark:text-gray-100" title="{{ $m->nama }}">{{ $m->nama }}</h3>
                        </div>
                        <div class="flex items-center gap-2 p-3 mt-auto border-t border-gray-100 dark:border-gray-700">
                            <a href="{{ route('meja.cetak', $m) }}" target="_blank"
                               class="inline-flex items-center justify-center flex-1 gap-1.5 h-10 text-sm font-semibold text-white bg-blue-600 rounded-xl hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
                               aria-label="Cetak QR {{ $m->nama }}">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/><rect x="6" y="14" width="12" height="8" rx="1"/></svg>
                                Cetak
                            </a>
                            <a href="{{ $m->url }}" target="_blank" title="Buka halaman pesan"
                               class="inline-flex items-center justify-center w-10 h-10 text-gray-600 border border-gray-300 rounded-xl dark:text-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
                               aria-label="Buka halaman pesan {{ $m->nama }}">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg>
                            </a>
                            <form method="POST" action="{{ route('meja.destroy', $m) }}" data-confirm="QR {{ $m->nama }} yang tertempel tidak akan berlaku lagi." data-confirm-title="Hapus {{ $m->nama }}?">
                                @csrf @method('DELETE')
                                <button title="Hapus meja"
                                        class="inline-flex items-center justify-center w-10 h-10 text-red-600 border border-red-200 rounded-xl dark:text-red-400 dark:border-red-900 hover:bg-red-50 dark:hover:bg-red-900/20 focus:outline-none focus:ring-2 focus:ring-red-500"
                                        aria-label="Hapus {{ $m->nama }}">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                </button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-admin-layout>
