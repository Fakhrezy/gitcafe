<x-admin-layout>
    <x-slot name="header">Promo</x-slot>

    <div class="p-4 space-y-6 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="max-w-2xl text-sm text-gray-600 dark:text-gray-400">Promo aktif dipakai otomatis di kasir dan pesan dari meja. Kalau ada beberapa promo aktif, yang dipakai promo dengan diskon terbesar.</p>
            <a href="{{ route('promo.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 font-semibold text-white bg-blue-600 rounded-xl hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Tambah promo
            </a>
        </div>

        @if($promos->isEmpty())
            <div class="p-10 text-center bg-white border-2 border-gray-300 border-dashed rounded-card dark:bg-gray-800 dark:border-gray-600">
                <p class="text-lg font-semibold text-gray-900 dark:text-gray-100">Belum ada promo</p>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Buat promo diskon menu tertentu atau "beli X gratis Y".</p>
            </div>
        @else
            <ul class="grid gap-4 md:grid-cols-2 2xl:grid-cols-3">
                @foreach($promos as $promo)
                    <li class="flex flex-col p-5 bg-white border shadow-sm rounded-card dark:bg-gray-800 {{ $promo->berlaku ? 'border-green-400 dark:border-green-700' : 'border-gray-200 dark:border-gray-700' }}">
                        <div class="flex items-start justify-between gap-3">
                            <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">{{ $promo->nama }}</h2>
                            @if($promo->berlaku)
                                <span class="px-2 py-1 text-xs font-semibold text-green-800 bg-green-100 rounded-full shrink-0 dark:bg-green-900/30 dark:text-green-300">Aktif hari ini</span>
                            @else
                                <span class="px-2 py-1 text-xs font-semibold text-gray-700 bg-gray-100 rounded-full shrink-0 dark:bg-gray-700 dark:text-gray-300">Tidak aktif</span>
                            @endif
                        </div>
                        <p class="mt-2 text-gray-800 first-letter:uppercase dark:text-gray-200">{{ $promo->deskripsi }}</p>
                        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                            @if($promo->mulai)
                                {{ $promo->mulai->translatedFormat('d M Y') }} – {{ $promo->selesai->translatedFormat('d M Y') }}
                            @else
                                Belum dijadwalkan
                            @endif
                        </p>
                        <div class="flex gap-2 pt-4 mt-auto">
                            <a href="{{ route('promo.edit', $promo) }}" class="flex-1 py-2 text-sm font-semibold text-center text-blue-700 border border-blue-200 rounded-xl dark:text-blue-300 dark:border-blue-800 hover:bg-blue-50 dark:hover:bg-blue-900/20 focus:outline-none focus:ring-2 focus:ring-blue-500">Atur</a>
                            <form method="POST" action="{{ route('promo.destroy', $promo) }}" data-confirm="Promo {{ $promo->nama }} dihapus. Riwayat transaksi tetap tersimpan." data-confirm-title="Hapus promo?">
                                @csrf @method('DELETE')
                                <button class="px-4 py-2 text-sm font-semibold text-red-600 border border-red-200 rounded-xl dark:text-red-400 dark:border-red-900 hover:bg-red-50 dark:hover:bg-red-900/20 focus:outline-none focus:ring-2 focus:ring-red-500">Hapus</button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-admin-layout>
