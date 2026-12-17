<x-admin-layout>
    <x-slot name="header">Acara komunitas</x-slot>

    <div class="p-6 space-y-6">
        @if(session('success'))
            <p class="p-4 text-green-800 border border-green-200 rounded-lg bg-green-50 dark:bg-green-900/20 dark:border-green-800 dark:text-green-300" role="status">{{ session('success') }}</p>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-gray-600 dark:text-gray-400">Ngoding bareng dan design critique night, gantian tiap Jumat malam. Acara mendatang tampil di halaman depan.</p>
            <a href="{{ route('acara.create') }}" class="px-4 py-2 font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">Tambah acara</a>
        </div>

        @foreach(['Mendatang' => $mendatang, 'Sudah lewat' => $lalu] as $judul => $acaras)
            <section class="bg-white border border-gray-200 shadow-sm rounded-card dark:bg-gray-800 dark:border-gray-700">
                <h2 class="px-6 py-4 text-lg font-semibold text-gray-900 border-b border-gray-200 dark:border-gray-700 dark:text-gray-100">{{ $judul }}</h2>
                @forelse($acaras as $acara)
                    <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 border-b border-gray-100 last:border-0 dark:border-gray-700">
                        <div>
                            <p class="font-medium text-gray-900 dark:text-gray-100">{{ $acara->judul }}</p>
                            <p class="text-sm text-gray-600 dark:text-gray-400">{{ $acara->jenis_label }} · {{ $acara->mulai->translatedFormat('l, d M Y H.i') }} WIB</p>
                        </div>
                        <div class="flex items-center gap-3 text-sm">
                            <a href="{{ route('acara.edit', $acara) }}" class="font-medium text-blue-700 hover:underline dark:text-blue-300">Edit</a>
                            <form method="POST" action="{{ route('acara.destroy', $acara) }}" onsubmit="return confirm('Hapus acara {{ addslashes($acara->judul) }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="font-medium text-red-700 hover:underline dark:text-red-400">Hapus</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="px-6 py-6 text-sm text-gray-600 dark:text-gray-400">
                        {{ $judul === 'Mendatang' ? 'Belum ada acara terjadwal. Tambahkan acara Jumat berikutnya.' : 'Belum ada acara yang lewat.' }}
                    </p>
                @endforelse
            </section>
        @endforeach
    </div>
</x-admin-layout>
