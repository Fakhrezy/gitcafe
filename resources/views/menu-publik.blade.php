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
                        <li class="flex flex-col overflow-hidden rounded-card border border-gc-muted/15 bg-gc-surface">
                            @if($menu->gambar)
                                <img src="{{ asset('storage/' . $menu->gambar) }}" alt="{{ $menu->nama_lengkap }}" loading="lazy" class="aspect-[4/3] w-full object-cover">
                            @else
                                <div class="flex aspect-[4/3] items-center justify-center bg-gc-bg/60 text-gc-muted/60" aria-hidden="true">
                                    @include('partials.menu-ikon', ['kategori' => $menu->kategori, 'class' => 'h-14 w-14'])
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
