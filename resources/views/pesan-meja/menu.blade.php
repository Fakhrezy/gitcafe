<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pesan · {{ $meja->nama }} · gitcafe</title>
    @include('partials.head-brand')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans antialiased bg-gc-bg text-gc-text">
<div x-data="{
        keranjang: {},
        buka: {{ $errors->any() ? 'true' : 'false' }},
        tambah(id, nama, harga) { const k = this.keranjang[id] ?? { nama, harga, jumlah: 0 }; k.jumlah++; this.keranjang[id] = k },
        kurang(id) { if (!this.keranjang[id]) return; if (--this.keranjang[id].jumlah < 1) delete this.keranjang[id]; if (!this.baris.length) this.buka = false },
        get baris() { return Object.entries(this.keranjang) },
        get jumlahItem() { return this.baris.reduce((t, [, k]) => t + k.jumlah, 0) },
        get total() { return this.baris.reduce((t, [, k]) => t + k.harga * k.jumlah, 0) },
        rp(n) { return 'Rp' + n.toLocaleString('id-ID') },
    }"
    x-init="keranjang = JSON.parse(sessionStorage.getItem('keranjang-meja') || '{}'); $watch('keranjang', v => sessionStorage.setItem('keranjang-meja', JSON.stringify(v)))">

    {{-- Header + kategori, menempel di atas saat di-scroll --}}
    <header class="sticky top-0 z-20 border-b border-gc-muted/15 bg-gc-bg/90 backdrop-blur">
        <div class="mx-auto max-w-5xl px-4 pt-4">
            <div class="flex items-baseline justify-between gap-3">
                <h1 class="text-xl font-bold tracking-wordmark">gitcafe</h1>
                <span class="rounded-full bg-gc-accent/15 px-3 py-1 font-mono text-sm font-semibold text-gc-accent">{{ $meja->nama }}</span>
            </div>
            <nav aria-label="Kategori menu" class="-mx-4 mt-3 flex gap-2 overflow-x-auto px-4 pb-3 [scrollbar-width:none]">
                @foreach($menuPerKategori as $kategori => $menus)
                    <a href="#{{ $kategori }}" class="shrink-0 rounded-full border border-gc-muted/30 px-4 py-1.5 text-sm text-gc-muted hover:border-gc-accent hover:text-gc-text focus:outline-none focus-visible:ring-2 focus-visible:ring-gc-accent">
                        {{ \App\Models\Menu::KATEGORI[$kategori] ?? $kategori }}
                    </a>
                @endforeach
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-4 pb-32">
        @if($promo)
            <div class="mt-4 rounded-card bg-gc-accent px-5 py-4 text-gc-bg">
                <p class="font-mono text-xs uppercase tracking-wider opacity-80">Promo</p>
                <p class="text-lg font-bold">{{ $promo->nama }}</p>
                <p class="first-letter:uppercase">{{ $promo->deskripsi }}</p>
                <p class="text-sm opacity-90">Otomatis dipotong di total pembayaran.</p>
            </div>
        @endif

        @foreach($menuPerKategori as $kategori => $menus)
            <section id="{{ $kategori }}" class="scroll-mt-32 pt-6" aria-labelledby="k-{{ $kategori }}">
                <h2 id="k-{{ $kategori }}" class="mb-3 text-lg font-bold">{{ \App\Models\Menu::KATEGORI[$kategori] ?? $kategori }}</h2>
                <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach($menus as $menu)
                        <li class="flex flex-col overflow-hidden rounded-2xl border border-gc-muted/15 bg-gc-surface"
                            :class="keranjang[{{ $menu->id }}] && 'ring-2 ring-gc-accent'">
                            <div class="relative">
                                @if($menu->gambar)
                                    <img src="{{ asset('storage/' . $menu->gambar) }}" alt="{{ $menu->nama_lengkap }}" loading="lazy" class="aspect-square w-full object-cover">
                                @else
                                    <div class="flex aspect-square items-center justify-center bg-gc-bg/60 text-gc-muted/60">
                                        @include('partials.menu-ikon', ['kategori' => $menu->kategori, 'class' => 'h-12 w-12'])
                                    </div>
                                @endif
                                <span x-show="keranjang[{{ $menu->id }}]" x-cloak x-text="keranjang[{{ $menu->id }}]?.jumlah"
                                      class="absolute right-2 top-2 flex h-7 min-w-7 items-center justify-center rounded-full bg-gc-accent px-2 font-mono text-sm font-bold text-gc-bg"></span>
                            </div>
                            <div class="flex flex-1 flex-col p-3">
                                <h3 class="line-clamp-2 font-bold leading-snug">{{ $menu->nama }}</h3>
                                <p class="line-clamp-1 text-xs text-gc-muted">{{ $menu->nama_asli }}</p>
                                @if($menu->deskripsi)
                                    <p class="mt-1 line-clamp-2 text-xs text-gc-muted">{{ $menu->deskripsi }}</p>
                                @endif
                                <p class="mt-auto pt-2 font-mono font-semibold text-gc-accent">{{ rupiah($menu->harga) }}</p>

                                <button type="button" x-show="!keranjang[{{ $menu->id }}]" @click="tambah({{ $menu->id }}, @js($menu->nama), {{ $menu->harga }})"
                                        class="mt-2 w-full rounded-lg bg-gc-accent py-2 text-sm font-bold text-gc-bg focus:outline-none focus-visible:ring-2 focus-visible:ring-gc-accent focus-visible:ring-offset-2 focus-visible:ring-offset-gc-surface"
                                        aria-label="Tambah {{ $menu->nama }} ke keranjang">+ Tambah</button>
                                <div x-show="keranjang[{{ $menu->id }}]" x-cloak class="mt-2 flex items-center justify-between rounded-lg border border-gc-accent/50 flex-wrap gap-3">
                                    <button type="button" @click="kurang({{ $menu->id }})" class="h-9 w-10 text-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-gc-accent" aria-label="Kurangi {{ $menu->nama }}">−</button>
                                    <span x-text="keranjang[{{ $menu->id }}]?.jumlah" class="font-mono font-semibold" aria-live="polite"></span>
                                    <button type="button" @click="tambah({{ $menu->id }}, @js($menu->nama), {{ $menu->harga }})" class="h-9 w-10 text-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-gc-accent" aria-label="Tambah {{ $menu->nama }}">+</button>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </main>

    {{-- Bilah keranjang di bawah; ketuk untuk membuka rincian dan checkout --}}
    <div x-show="baris.length" x-cloak class="fixed inset-x-0 bottom-0 z-30">
        <div x-show="buka" x-transition.opacity class="fixed inset-0 bg-black/50" @click="buka = false" aria-hidden="true"></div>

        <form method="POST" action="{{ $actionUrl }}" class="relative mx-auto max-w-5xl rounded-t-3xl border-t border-gc-muted/20 bg-gc-surface shadow-2xl">
            @csrf
            <template x-for="([id, k], i) in baris" :key="id">
                <span>
                    <input type="hidden" :name="`items[${i}][menu_id]`" :value="id">
                    <input type="hidden" :name="`items[${i}][jumlah]`" :value="k.jumlah">
                </span>
            </template>

            <div x-show="buka" x-transition class="max-h-[60vh] overflow-y-auto px-5 pt-5" role="dialog" aria-label="Keranjang">
                <div class="flex items-center justify-between flex-wrap gap-3">
                    <h2 class="text-lg font-bold">Keranjang · {{ $meja->nama }}</h2>
                    <button type="button" @click="buka = false" class="rounded-full p-2 text-gc-muted hover:text-gc-text focus:outline-none focus-visible:ring-2 focus-visible:ring-gc-accent" aria-label="Tutup keranjang">✕</button>
                </div>

                @if($errors->any())
                    <div class="mt-3 rounded-lg border border-red-500/40 bg-red-500/10 p-3 text-sm" role="alert">
                        @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
                    </div>
                @endif

                <ul class="mt-3 divide-y divide-gc-muted/15">
                    <template x-for="[id, k] in baris" :key="id">
                        <li class="flex items-center gap-3 py-3">
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium" x-text="k.nama"></p>
                                <p class="font-mono text-sm text-gc-muted" x-text="rp(k.harga * k.jumlah)"></p>
                            </div>
                            <div class="flex items-center rounded-lg border border-gc-muted/30">
                                <button type="button" @click="kurang(id)" class="h-9 w-9 focus:outline-none focus-visible:ring-2 focus-visible:ring-gc-accent" :aria-label="'Kurangi ' + k.nama">−</button>
                                <span class="w-6 text-center font-mono" x-text="k.jumlah"></span>
                                <button type="button" @click="tambah(id, k.nama, k.harga)" class="h-9 w-9 focus:outline-none focus-visible:ring-2 focus-visible:ring-gc-accent" :aria-label="'Tambah ' + k.nama">+</button>
                            </div>
                        </li>
                    </template>
                </ul>

                <label class="mt-2 block text-sm">
                    <span class="text-gc-muted">Nama kamu (dipanggil saat pesanan siap)</span>
                    <input name="nama_pelanggan" :required="buka" maxlength="50" value="{{ old('nama_pelanggan') }}" autocomplete="given-name"
                           class="mt-1 w-full rounded-lg border border-gc-muted/30 bg-gc-bg px-3 py-2 text-gc-text focus:border-gc-accent focus:outline-none focus:ring-2 focus:ring-gc-accent">
                </label>
                <p class="mt-2 text-xs text-gc-muted">Total akhir (setelah promo) muncul di halaman pembayaran QRIS.</p>
            </div>

            <div class="flex items-center gap-3 px-5 py-4">
                <button type="button" @click="buka = !buka" class="flex min-w-0 flex-1 items-center gap-3 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-gc-accent rounded-lg" :aria-expanded="buka">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-gc-accent/15 font-mono font-bold text-gc-accent" x-text="jumlahItem"></span>
                    <span class="min-w-0">
                        <span class="block text-xs text-gc-muted" x-text="buka ? 'Sembunyikan rincian' : 'Lihat keranjang'"></span>
                        <span class="block font-mono text-lg font-bold" x-text="rp(total)"></span>
                    </span>
                </button>
                <button x-show="buka" type="submit" class="rounded-lg bg-gc-accent px-5 py-3 font-bold text-gc-bg focus:outline-none focus-visible:ring-2 focus-visible:ring-gc-accent focus-visible:ring-offset-2 focus-visible:ring-offset-gc-surface">Bayar QRIS</button>
                <button x-show="!buka" type="button" @click="buka = true" class="rounded-lg bg-gc-accent px-5 py-3 font-bold text-gc-bg focus:outline-none focus-visible:ring-2 focus-visible:ring-gc-accent focus-visible:ring-offset-2 focus-visible:ring-offset-gc-surface">Checkout</button>
            </div>
        </form>
    </div>
</div>
</body>
</html>
