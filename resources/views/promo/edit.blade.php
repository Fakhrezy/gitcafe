<x-admin-layout>
    <x-slot name="header">Atur promo</x-slot>

    <div class="max-w-xl p-6">
        <form method="POST" action="{{ route('promo.update', $promo) }}" class="p-6 space-y-5 bg-white border border-gray-200 shadow-sm rounded-card dark:bg-gray-800 dark:border-gray-700">
            @csrf
            @method('PUT')

            @foreach([['nama', 'Nama promo', 'text', $promo->nama], ['persen', 'Diskon (%)', 'number', $promo->persen], ['mulai', 'Mulai', 'date', $promo->mulai?->toDateString()], ['selesai', 'Selesai', 'date', $promo->selesai?->toDateString()]] as [$field, $label, $type, $value])
                <div>
                    <label for="{{ $field }}" class="block mb-1 text-sm font-medium text-gray-700 dark:text-gray-300">{{ $label }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ old($field, $value) }}" @if($type === 'number') min="1" max="100" @endif
                           class="w-full px-3 py-2 text-gray-900 bg-white border border-gray-300 rounded-lg dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error($field) border-red-500 @enderror">
                    @error($field)
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach
            <p class="text-sm text-gray-600 dark:text-gray-400">Kosongkan tanggal mulai dan selesai untuk menonaktifkan promo. Jam mengikuti WIB.</p>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('promo.index') }}" class="px-4 py-2 font-medium text-gray-700 bg-gray-100 rounded-lg dark:bg-gray-700 dark:text-gray-200 hover:bg-gray-200 dark:hover:bg-gray-600">Batal</a>
                <button type="submit" class="px-4 py-2 font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">Simpan promo</button>
            </div>
        </form>
    </div>
</x-admin-layout>
