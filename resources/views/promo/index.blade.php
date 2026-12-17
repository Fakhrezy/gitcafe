<x-admin-layout>
    <x-slot name="header">Promo</x-slot>

    <div class="p-6 space-y-6">
        @if(session('success'))
            <p class="p-4 text-green-800 border border-green-200 rounded-lg bg-green-50 dark:bg-green-900/20 dark:border-green-800 dark:text-green-300" role="status">{{ session('success') }}</p>
        @endif

        <div class="bg-white border border-gray-200 shadow-sm rounded-card dark:bg-gray-800 dark:border-gray-700">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Promo pelanggan</h2>
                <p class="text-sm text-gray-600 dark:text-gray-400">Promo aktif dipakai otomatis di kasir. Diskon tidak ditumpuk dengan diskon mahasiswa: yang terbesar yang dipakai.</p>
            </div>
            <table class="min-w-full text-sm">
                <thead class="text-left text-gray-600 bg-gray-50 dark:bg-gray-700/50 dark:text-gray-300">
                    <tr>
                        <th class="px-6 py-3 font-medium">Promo</th>
                        <th class="px-6 py-3 font-medium">Diskon</th>
                        <th class="px-6 py-3 font-medium">Periode</th>
                        <th class="px-6 py-3 font-medium">Status</th>
                        <th class="px-6 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($promos as $promo)
                        <tr class="text-gray-900 dark:text-gray-100">
                            <td class="px-6 py-4 font-medium">{{ $promo->nama }}</td>
                            <td class="px-6 py-4 font-mono">{{ $promo->persen }}%</td>
                            <td class="px-6 py-4">
                                @if($promo->mulai)
                                    {{ $promo->mulai->translatedFormat('d M Y') }} – {{ $promo->selesai->translatedFormat('d M Y') }}
                                @else
                                    <span class="text-gray-500 dark:text-gray-400">Belum dijadwalkan</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($promo->berlaku)
                                    <span class="px-2 py-1 text-xs font-semibold text-green-800 bg-green-100 rounded-full dark:bg-green-900/30 dark:text-green-300">Aktif hari ini</span>
                                @else
                                    <span class="px-2 py-1 text-xs font-semibold text-gray-700 bg-gray-100 rounded-full dark:bg-gray-700 dark:text-gray-300">Tidak aktif</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('promo.edit', $promo) }}" class="font-medium text-blue-700 hover:underline dark:text-blue-300">Atur jadwal</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-admin-layout>
