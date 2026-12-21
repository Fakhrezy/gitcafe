<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>gitcafe — Commit kopimu, push idemu.</title>
    <meta name="description" content="Kafe bertema IT dan desain dekat kampus ITENAS Bandung. Ngopi, ngoding, ngedesain dengan harga mahasiswa.">
    @include('partials.head-brand')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .cursor { display: inline-block; width: .6ch; height: 1.1em; vertical-align: text-bottom; background: currentColor; animation: blink 1.1s steps(1) infinite; }
        @keyframes blink { 50% { opacity: 0; } }
        @media (prefers-reduced-motion: reduce) { .cursor { animation: none; } }
        /* Pola doodle kopi dari bg.png (garis cokelat transparan), diulang tanpa sambungan. */
        body { isolation: isolate; }
        body::before {
            content: ""; position: fixed; inset: 0; z-index: -1; pointer-events: none;
            background: url('{{ asset('images/pattern.png') }}') 0 0 / 368px repeat;
            opacity: .28;
        }
        .dark body::before { opacity: .18; }
    </style>
</head>
<body class="min-h-screen font-sans antialiased bg-gc-bg text-gc-text selection:bg-gc-accent selection:text-gc-bg">
    <a href="#menu" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-gc-accent focus:px-3 focus:py-2 focus:text-gc-bg">Langsung ke menu</a>

    @include('partials.public-header')

    <main>
        {{-- Hero --}}
        <section class="mx-auto grid max-w-6xl items-center gap-12 px-6 pb-20 pt-10 lg:grid-cols-[1.15fr_1fr] lg:pt-16">
            <div>
                <p class="font-mono text-sm text-gc-code">ngopi · ngoding · ngedesain</p>
                <h1 class="mt-5 text-5xl font-bold leading-[1.02] tracking-wordmark sm:text-7xl">Commit kopimu, push idemu.</h1>
                <p class="mt-6 max-w-[34rem] text-lg leading-relaxed text-gc-muted">
                    Pusing ngepush kode ke git conflict terus? Langsung aja cobain kopi kami, dijamin langsung <code class="font-mono text-gc-code">--force</code>.
                </p>
                <div class="mt-9 flex flex-wrap gap-3">
                    <a href="{{ route('menu.publik') }}" class="rounded-full bg-gc-accent px-6 py-3 font-bold text-gc-bg hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-gc-text focus-visible:ring-offset-2 focus-visible:ring-offset-gc-bg">Lihat menu</a>
                    <a href="#tempat" class="rounded-full border border-gc-muted/40 px-6 py-3 font-bold hover:border-gc-accent focus:outline-none focus-visible:ring-2 focus-visible:ring-gc-accent">Cek tempatnya</a>
                </div>
            </div>

            <div>
            {{-- Garis meja di gambar duduk tepat di tepi atas kartu terminal. --}}
            <img src="{{ asset('images/gambar1.png') }}" alt="Ilustrasi orang mengernyit menatap layar komputer" width="600" height="340"
                 class="relative z-10 ml-auto mr-6 -mb-[18px] w-64 dark:invert sm:w-72">
            <div class="rounded-[1.75rem] bg-gc-surface p-6 font-mono text-sm leading-7 shadow-2xl shadow-black/30 sm:p-8" aria-label="Status gitcafe hari ini">
                <div class="mb-5 flex gap-2" aria-hidden="true">
                    <span class="h-3 w-3 rounded-full bg-gc-muted/30"></span>
                    <span class="h-3 w-3 rounded-full bg-gc-muted/30"></span>
                    <span class="h-3 w-3 rounded-full bg-gc-accent"></span>
                </div>
                <p><span class="text-gc-code">$</span> git status</p>
                @if($buka)
                    <p class="text-gc-code">On branch main: lagi buka sampai 23.00 WIB</p>
                @else
                    <p class="text-gc-accent">Lagi tutup. Buka lagi jam 10.00 WIB</p>
                @endif
                <p class="text-gc-muted"># 24 kursi, Wi-Fi kencang, colokan di setiap meja</p>
                <p class="mt-4"><span class="text-gc-code">$</span> git commit -m "ngopi dulu"</p>
                <p class="text-gc-muted">[main] Hotfix (kopi tubruk) buat yang deadline-nya mepet: {{ rupiah(10000) }}</p>
                <p class="mt-4"><span class="text-gc-code">$</span> <span class="cursor text-gc-accent" aria-hidden="true"></span></p>
            </div>
            </div>
        </section>

        {{-- Agenda & promo dari admin --}}
        @if($promo || $acaras->isNotEmpty())
        <section id="agenda" class="scroll-mt-6 border-t border-gc-muted/15">
            <div class="mx-auto max-w-6xl px-6 py-20">
                <p class="font-mono text-sm text-gc-code">$ git log --upcoming</p>
                <h2 class="mt-3 text-4xl font-bold tracking-wordmark">Agenda &amp; promo</h2>

                <div class="mt-10 grid gap-6 {{ $promo && $acaras->isNotEmpty() ? 'lg:grid-cols-[1fr_1.4fr]' : '' }}">
                    @if($promo)
                        <article class="flex flex-col rounded-[1.75rem] bg-gc-accent p-7 text-gc-bg sm:p-8">
                            <p class="font-mono text-sm font-semibold uppercase tracking-wide opacity-80">Promo berlangsung</p>
                            <h3 class="mt-3 text-3xl font-bold tracking-wordmark">{{ $promo->nama }}</h3>
                            <p class="mt-3 text-lg leading-relaxed">{{ ucfirst($promo->deskripsi) }}.</p>
                            <p class="mt-auto pt-6 font-mono text-sm opacity-80">
                                Berlaku sampai {{ $promo->selesai->translatedFormat('l, d F Y') }}
                            </p>
                        </article>
                    @endif

                    @if($acaras->isNotEmpty())
                        <ol class="divide-y divide-gc-muted/15 self-start rounded-[1.75rem] bg-gc-surface px-7 sm:px-8">
                            @foreach($acaras as $acara)
                                <li class="grid gap-x-6 gap-y-1 py-6 sm:grid-cols-[8.5rem_1fr]">
                                    <time datetime="{{ $acara->mulai->toIso8601String() }}" class="font-mono text-sm leading-6 text-gc-accent">
                                        {{ $acara->mulai->translatedFormat('D, d M') }}<br class="hidden sm:block">
                                        <span class="text-gc-muted">{{ $acara->mulai->format('H.i') }} WIB</span>
                                    </time>
                                    <div>
                                        <p class="font-mono text-xs uppercase tracking-wide text-gc-code">{{ $acara->jenis_label }}</p>
                                        <h3 class="mt-1 text-lg font-bold">{{ $acara->judul }}</h3>
                                        @if($acara->deskripsi)
                                            <p class="mt-1 leading-relaxed text-gc-muted">{{ $acara->deskripsi }}</p>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            </div>
        </section>
        @endif

        {{-- Menu sebagai kode --}}
        <section id="menu" class="scroll-mt-6 border-t border-gc-muted/15">
            <div class="mx-auto max-w-6xl px-6 py-20">
                <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:gap-10">
                    <div class="max-w-2xl sm:pb-10">
                        <h2 class="text-4xl font-bold tracking-wordmark">Menu</h2>
                        <p class="mt-3 leading-relaxed text-gc-muted">Nama menunya pakai istilah anak IT dan desain. Nama aslinya ada di komentar, jadi nggak perlu nebak.</p>
                    </div>
                    {{-- Badan di gambar terpotong rata bawah, jadi tampak berdiri di belakang kartu menu. --}}
                    <img src="{{ asset('images/thinking.png') }}" alt="Ilustrasi orang berpikir sambil memegang secangkir kopi" width="617" height="603" loading="lazy"
                         class="order-last ml-4 w-36 shrink-0 self-start dark:invert sm:order-first sm:ml-6 sm:w-48">
                </div>

                <div class="overflow-hidden rounded-[1.75rem] bg-gc-surface font-mono text-sm sm:text-[0.95rem]">
                    <p class="px-6 pt-6 text-gc-muted sm:px-8">menu = {</p>
                    @foreach($menuPerKategori as $kategori => $menus)
                        <div class="px-6 pt-5 sm:px-8 {{ $loop->last ? 'pb-1' : '' }}">
                            <h3 class="pl-4 text-gc-code sm:pl-6">{{ \Illuminate\Support\Str::slug(\App\Models\Menu::KATEGORI[$kategori] ?? $kategori, '_') }}: [</h3>
                            <ul class="mt-1">
                                @foreach($menus as $menu)
                                    <li class="grid grid-cols-[1fr_auto] gap-x-4 rounded-xl py-2 pl-8 pr-2 hover:bg-gc-bg/40 sm:grid-cols-[minmax(0,15rem)_1fr_auto] sm:pl-12">
                                        <span class="font-sans font-bold text-gc-text">{{ $menu->nama }}</span>
                                        <span class="col-start-1 row-start-2 text-gc-muted sm:col-start-2 sm:row-start-1"># {{ $menu->nama_asli }}</span>
                                        <span class="col-start-2 row-start-1 text-right font-semibold text-gc-accent sm:col-start-3">{{ rupiah($menu->harga) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                            <p class="pl-4 text-gc-muted sm:pl-6">],</p>
                        </div>
                    @endforeach
                    <p class="px-6 pb-6 pt-1 text-gc-muted sm:px-8">}</p>
                </div>
            </div>
        </section>

        {{-- Tempat --}}
        <section id="tempat" class="scroll-mt-6 border-t border-gc-muted/15">
            <div class="mx-auto max-w-6xl px-6 py-20">
                <h2 class="max-w-2xl text-4xl font-bold tracking-wordmark">Tempat buat nugas sampai kelar</h2>
                <dl class="mt-12 grid gap-10 md:grid-cols-3">
                    <div>
                        <dt class="flex items-center gap-3 text-lg font-bold">
                            <svg class="h-6 w-6 text-gc-accent" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22v-5"/><path d="M9 8V2"/><path d="M15 8V2"/><path d="M18 8v5a4 4 0 0 1-4 4h-4a4 4 0 0 1-4-4V8Z"/></svg>
                            Ruang kerja cozy
                        </dt>
                        <dd class="mt-3 leading-relaxed text-gc-muted">Sekitar 24 kursi, Wi-Fi cepat, colokan di setiap meja, dan lampu hangat yang nggak bikin mata capek.</dd>
                    </div>
                    <div>
                        <dt class="flex items-center gap-3 text-lg font-bold">
                            <svg class="h-6 w-6 text-gc-accent" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg>
                            Photobooth git snapshot
                        </dt>
                        <dd class="mt-3 leading-relaxed text-gc-muted">Foto strip cetak dengan bingkai bertema kode dan desain. {{ rupiah(15000) }} per sesi.</dd>
                    </div>
                    <div>
                        <dt class="flex items-center gap-3 text-lg font-bold">
                            <svg class="h-6 w-6 text-gc-accent" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
                            Spot foto
                        </dt>
                        <dd class="mt-3 leading-relaxed text-gc-muted">Dinding "404 Not Found", neon <code class="font-mono text-gc-code">git commit -m "ngopi dulu"</code>, dan sudut color palette.</dd>
                    </div>
                </dl>
                <p class="mt-12 font-mono text-sm text-gc-muted">Buka setiap hari, 10.00–23.00 WIB.</p>
            </div>
        </section>

        {{-- Program pelanggan --}}
        <section id="program" class="scroll-mt-6 border-t border-gc-muted/15">
            <div class="mx-auto max-w-6xl px-6 py-20">
                <h2 class="max-w-2xl text-4xl font-bold tracking-wordmark">Biar makin sering mampir</h2>
                <ul class="mt-10 divide-y divide-gc-muted/15 border-y border-gc-muted/15">
                    <li class="grid gap-2 py-6 sm:grid-cols-[16rem_1fr]">
                        <span class="font-mono text-gc-code">commit history</span>
                        <span class="leading-relaxed">Stempel digital: beli 9 minuman, gratis 1.</span>
                    </li>
                    <li class="grid gap-2 py-6 sm:grid-cols-[16rem_1fr]">
                        <span class="font-mono text-gc-code">diskon mahasiswa</span>
                        <span class="leading-relaxed">Tunjukkan KTM, dapat diskon 10%.</span>
                    </li>
                    <li class="grid gap-2 py-6 sm:grid-cols-[16rem_1fr]">
                        <span class="font-mono text-gc-code">jumat malam</span>
                        <div>
                            <p class="leading-relaxed">Ngoding bareng dan design critique night, gantian tiap Jumat.</p>
                            @if($acaras->isNotEmpty())
                                <a href="#agenda" class="mt-2 inline-block font-mono text-sm text-gc-accent underline-offset-4 hover:underline">Lihat jadwal terdekat</a>
                            @endif
                        </div>
                    </li>
                    <li class="grid gap-2 py-6 sm:grid-cols-[16rem_1fr]">
                        <span class="font-mono text-gc-code">repost</span>
                        <span class="leading-relaxed">Foto dari photobooth bisa kami repost di Instagram.</span>
                    </li>
                </ul>
            </div>
        </section>
    </main>

    @include('partials.public-footer')
</body>
</html>
