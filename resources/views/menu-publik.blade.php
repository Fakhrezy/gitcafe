@php
    // Ikon Lucide per kelompok kategori, dipakai kalau menu belum punya foto.
    $ikon = [
        'kue' => '<path d="M16 13H3"/><path d="M16 17H3"/><path d="m7.2 7.9-3.388 2.5A2 2 0 0 0 3 12.01V20a1 1 0 0 0 1 1h16a1 1 0 0 0 1-1v-8.654c0-2-2.44-6.026-6.44-8.026a1 1 0 0 0-1.082.057L10.4 5.6"/><circle cx="9" cy="7" r="2"/>',
        'gorengan' => '<path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5"/><path d="M8.5 8.5v.01"/><path d="M16 15.5v.01"/><path d="M12 12v.01"/><path d="M11 17v.01"/><path d="M7 14v.01"/>',
        'paket' => '<path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z"/><path d="M12 22V12"/><path d="M3.29 7 12 12l8.71-5"/><path d="m7.5 4.27 9 5.15"/>',
        'layanan' => '<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/>',
        'minuman' => '<path d="M10 2v2"/><path d="M14 2v2"/><path d="M16 8a1 1 0 0 1 1 1v8a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V9a1 1 0 0 1 1-1h14a4 4 0 1 1 0 8h-1"/><path d="M6 2v2"/>',
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Menu · gitcafe</title>
    <meta name="description" content="Menu gitcafe: kopi, non-kopi, kue, gorengan, paket, dan photobooth, lengkap dengan harga.">
    @include('partials.head-brand')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans antialiased bg-gc-bg text-gc-text selection:bg-gc-accent selection:text-gc-bg">
    @include('partials.public-header')

    <main class="mx-auto max-w-6xl px-6 pb-24">
        <div class="pt-6 pb-10">
            <p class="font-mono text-sm text-gc-code">$ git log --menu</p>
            <h1 class="mt-3 text-4xl font-bold tracking-wordmark sm:text-5xl">Menu</h1>
            <p class="mt-3 max-w-[38rem] text-gc-muted">Nama tema di depan, nama aslinya tepat di bawahnya, jadi kamu tahu persis apa yang kamu pesan.</p>

            <nav aria-label="Kategori menu" class="mt-8 flex flex-wrap gap-2">
                @foreach($menuPerKategori as $kategori => $menus)
                    <a href="#{{ $kategori }}" class="rounded-full border border-gc-muted/30 px-4 py-1.5 text-sm text-gc-muted hover:border-gc-accent hover:text-gc-text focus:outline-none focus-visible:ring-2 focus-visible:ring-gc-accent">
                        {{ \App\Models\Menu::KATEGORI[$kategori] ?? $kategori }}
                    </a>
                @endforeach
            </nav>
        </div>

        @forelse($menuPerKategori as $kategori => $menus)
            <section id="{{ $kategori }}" class="scroll-mt-6 border-t border-gc-muted/15 py-10" aria-labelledby="judul-{{ $kategori }}">
                <h2 id="judul-{{ $kategori }}" class="text-2xl font-bold">{{ \App\Models\Menu::KATEGORI[$kategori] ?? $kategori }}</h2>

                <ul class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($menus as $menu)
                        @php $kunci = in_array($menu->kategori, \App\Models\Menu::KATEGORI_MINUMAN) ? 'minuman' : $menu->kategori; @endphp
                        <li class="flex flex-col overflow-hidden rounded-card border border-gc-muted/15 bg-gc-surface">
                            @if($menu->gambar)
                                <img src="{{ asset('storage/' . $menu->gambar) }}" alt="{{ $menu->nama_lengkap }}" loading="lazy" class="aspect-[4/3] w-full object-cover">
                            @else
                                <div class="flex aspect-[4/3] items-center justify-center bg-gc-bg/60 text-gc-muted/60" aria-hidden="true">
                                    <svg class="h-14 w-14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">{!! $ikon[$kunci] ?? $ikon['minuman'] !!}</svg>
                                </div>
                            @endif
                            <div class="flex flex-1 flex-col p-5">
                                <h3 class="text-lg font-bold leading-snug">{{ $menu->nama }}</h3>
                                <p class="text-sm text-gc-muted">{{ $menu->nama_asli }}</p>
                                @if($menu->deskripsi)
                                    <p class="mt-3 text-sm leading-relaxed">{{ $menu->deskripsi }}</p>
                                @endif
                                <p class="mt-auto pt-4 font-mono text-lg font-semibold text-gc-accent">{{ rupiah($menu->harga) }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @empty
            <p class="border-t border-gc-muted/15 py-10 text-gc-muted">Menu sedang disiapkan. Cek lagi sebentar lagi.</p>
        @endforelse
    </main>

    @include('partials.public-footer')
</body>
</html>
