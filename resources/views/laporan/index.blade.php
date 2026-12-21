@php
    use App\Http\Controllers\LaporanController as L;
    $maxHari = max(L::TITIK_IMPAS_PER_HARI, $hari->max('jumlah') ?: 0);
    $tile = 'p-5 bg-white border border-gray-200 shadow-sm rounded-card dark:bg-gray-800 dark:border-gray-700';
@endphp
<x-admin-layout>
    <x-slot name="header">Laporan</x-slot>

    <div class="p-6 space-y-6">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div>
                <label for="dari" class="block mb-1 text-sm font-medium text-gray-700 dark:text-gray-300">Dari</label>
                <input id="dari" name="dari" type="date" value="{{ $dari->toDateString() }}" class="px-3 py-2 text-gray-900 bg-white border border-gray-300 rounded-lg dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label for="sampai" class="block mb-1 text-sm font-medium text-gray-700 dark:text-gray-300">Sampai</label>
                <input id="sampai" name="sampai" type="date" value="{{ $sampai->toDateString() }}" class="px-3 py-2 text-gray-900 bg-white border border-gray-300 rounded-lg dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 focus:ring-2 focus:ring-blue-500">
            </div>
            <button type="submit" class="px-4 py-2 font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">Tampilkan</button>
            @error('sampai') <p class="w-full text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
        </form>

        {{-- Angka kunci vs estimasi product.md §7 --}}
        <div class="grid gap-4 md:grid-cols-3">
            <div class="{{ $tile }}">
                <p class="text-sm text-gray-600 dark:text-gray-400">Penjualan</p>
                <p class="mt-1 font-mono text-3xl font-semibold text-gray-900 dark:text-gray-100">{{ rupiah($total) }}</p>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ $jumlah }} transaksi, setelah diskon</p>
            </div>
            <div class="{{ $tile }}">
                <p class="text-sm text-gray-600 dark:text-gray-400">Transaksi per hari</p>
                <p class="mt-1 font-mono text-3xl font-semibold text-gray-900 dark:text-gray-100">{{ str_replace('.', ',', $rataPerHari) }}</p>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Titik impas ±{{ L::TITIK_IMPAS_PER_HARI }}/hari · tercapai {{ $hariImpas }} dari {{ $hari->count() }} hari</p>
            </div>
            <div class="{{ $tile }}">
                <p class="text-sm text-gray-600 dark:text-gray-400">Rata-rata transaksi</p>
                <p class="mt-1 font-mono text-3xl font-semibold text-gray-900 dark:text-gray-100">{{ rupiah($rataRata) }}</p>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Estimasi {{ rupiah(L::TARGET_RATA_RATA) }}
                    @if($jumlah) · {{ $rataRata >= L::TARGET_RATA_RATA ? 'di atas' : 'di bawah' }} estimasi @endif</p>
            </div>
        </div>

        {{-- Porsi pendapatan per kelompok vs target --}}
        <section class="{{ $tile }}">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Porsi pendapatan</h2>
            <p class="text-sm text-gray-600 dark:text-gray-400">Dari harga item setelah item gratis, sebelum diskon persen. Garis tegak = target porsi.</p>
            <div class="overflow-x-auto">
            <table class="w-full mt-4 text-sm min-w-[32rem]">
                <thead class="text-left text-gray-600 dark:text-gray-400">
                    <tr>
                        <th class="py-2 font-medium">Kelompok</th>
                        <th class="w-1/2 py-2 font-medium"><span class="sr-only">Grafik porsi</span></th>
                        <th class="py-2 font-medium text-right">Porsi</th>
                        <th class="py-2 font-medium text-right">Target</th>
                        <th class="py-2 font-medium text-right">Nilai</th>
                    </tr>
                </thead>
                <tbody class="text-gray-900 dark:text-gray-100">
                    @foreach($porsi as $p)
                        <tr class="border-t border-gray-100 dark:border-gray-700">
                            <td class="py-3 pr-4">{{ $p['label'] }}</td>
                            <td class="py-3 pr-4">
                                <div class="relative h-3" title="{{ $p['label'] }}: {{ $p['persen'] }}% (target {{ $p['target'] }}%)" aria-hidden="true">
                                    <div class="absolute inset-y-0 left-0 rounded-r bg-gc-accent" style="width: {{ min($p['persen'], 100) }}%"></div>
                                    <div class="absolute -inset-y-1 w-0.5 bg-gray-900 dark:bg-gray-100" style="left: {{ $p['target'] }}%"></div>
                                </div>
                            </td>
                            <td class="py-3 font-mono text-right">{{ str_replace('.', ',', $p['persen']) }}%</td>
                            <td class="py-3 font-mono text-right text-gray-600 dark:text-gray-400">{{ $p['target'] }}%</td>
                            <td class="py-3 pl-4 font-mono text-right">{{ rupiah($p['nilai']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            </div>
            <p class="mt-4 text-sm text-gray-600 dark:text-gray-400">Photobooth: {{ $photobooth['sesi'] }} sesi, {{ $photobooth['gratis'] }} di antaranya gratis dari promo.</p>
        </section>

        {{-- Transaksi per hari vs titik impas --}}
        <section class="{{ $tile }}">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Transaksi per hari</h2>
            <p class="text-sm text-gray-600 dark:text-gray-400">Garis tegak = titik impas {{ L::TITIK_IMPAS_PER_HARI }} transaksi.</p>
            <div class="overflow-x-auto">
            <table class="w-full mt-4 text-sm min-w-[32rem]">
                <thead class="text-left text-gray-600 dark:text-gray-400">
                    <tr>
                        <th class="py-2 font-medium">Tanggal</th>
                        <th class="w-1/2 py-2 font-medium"><span class="sr-only">Grafik transaksi</span></th>
                        <th class="py-2 font-medium text-right">Transaksi</th>
                        <th class="py-2 font-medium text-right">Penjualan</th>
                    </tr>
                </thead>
                <tbody class="text-gray-900 dark:text-gray-100">
                    @forelse($hari as $h)
                        <tr class="border-t border-gray-100 dark:border-gray-700">
                            <td class="py-2 pr-4 whitespace-nowrap">{{ $h['tanggal']->translatedFormat('D, d M') }}</td>
                            <td class="py-2 pr-4">
                                <div class="relative h-2.5" title="{{ $h['jumlah'] }} transaksi" aria-hidden="true">
                                    <div class="absolute inset-y-0 left-0 rounded-r bg-gc-accent" style="width: {{ $h['jumlah'] / $maxHari * 100 }}%"></div>
                                    <div class="absolute -inset-y-1 w-0.5 bg-gray-900 dark:bg-gray-100" style="left: {{ L::TITIK_IMPAS_PER_HARI / $maxHari * 100 }}%"></div>
                                </div>
                            </td>
                            <td class="py-2 font-mono text-right">{{ $h['jumlah'] }}{{ $h['jumlah'] >= L::TITIK_IMPAS_PER_HARI ? ' (impas)' : '' }}</td>
                            <td class="py-2 pl-4 font-mono text-right">{{ rupiah($h['total']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-gray-600 dark:text-gray-400">Belum ada hari yang berjalan di periode ini. Pilih tanggal lain.</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </section>
    </div>
</x-admin-layout>
