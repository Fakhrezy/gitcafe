<x-admin-layout>
    <x-slot name="header">{{ $acara->exists ? 'Edit acara' : 'Tambah acara' }}</x-slot>

    <div class="max-w-xl p-6">
        <form method="POST" action="{{ $acara->exists ? route('acara.update', $acara) : route('acara.store') }}" class="p-6 space-y-5 bg-white border border-gray-200 shadow-sm rounded-card dark:bg-gray-800 dark:border-gray-700">
            @csrf
            @if($acara->exists) @method('PUT') @endif

            <div>
                <label for="jenis" class="block mb-1 text-sm font-medium text-gray-700 dark:text-gray-300">Jenis</label>
                <select id="jenis" name="jenis" class="w-full px-3 py-2 text-gray-900 bg-white border border-gray-300 rounded-lg dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 focus:ring-2 focus:ring-blue-500">
                    @foreach(\App\Models\Acara::JENIS as $value => $label)
                        <option value="{{ $value }}" @selected(old('jenis', $acara->jenis) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('jenis') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="judul" class="block mb-1 text-sm font-medium text-gray-700 dark:text-gray-300">Judul</label>
                <input id="judul" name="judul" type="text" value="{{ old('judul', $acara->judul) }}" placeholder="Contoh: Bikin portfolio pakai Laravel" required
                       class="w-full px-3 py-2 text-gray-900 bg-white border border-gray-300 rounded-lg dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 focus:ring-2 focus:ring-blue-500 @error('judul') border-red-500 @enderror">
                @error('judul') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="mulai" class="block mb-1 text-sm font-medium text-gray-700 dark:text-gray-300">Mulai (WIB)</label>
                <input id="mulai" name="mulai" type="datetime-local" value="{{ old('mulai', $acara->mulai?->format('Y-m-d\TH:i')) }}" required
                       class="w-full px-3 py-2 text-gray-900 bg-white border border-gray-300 rounded-lg dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 focus:ring-2 focus:ring-blue-500 @error('mulai') border-red-500 @enderror">
                @error('mulai') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="deskripsi" class="block mb-1 text-sm font-medium text-gray-700 dark:text-gray-300">Deskripsi <span class="font-normal text-gray-500 dark:text-gray-400">(opsional)</span></label>
                <textarea id="deskripsi" name="deskripsi" rows="3" class="w-full px-3 py-2 text-gray-900 bg-white border border-gray-300 rounded-lg dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 focus:ring-2 focus:ring-blue-500">{{ old('deskripsi', $acara->deskripsi) }}</textarea>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('acara.index') }}" class="px-4 py-2 font-medium text-gray-700 bg-gray-100 rounded-lg dark:bg-gray-700 dark:text-gray-200 hover:bg-gray-200 dark:hover:bg-gray-600">Batal</a>
                <button type="submit" class="px-4 py-2 font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">Simpan acara</button>
            </div>
        </form>
    </div>
</x-admin-layout>
