<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if(in_array($transaksi->status, ['bayar', 'antri', 'proses']))
        {{-- ponytail: refresh halaman tiap 10 detik; ganti polling/websocket kalau perlu lebih real-time --}}
        <meta http-equiv="refresh" content="10">
    @endif
    <title>Pesanan {{ $transaksi->kode_transaksi }} · gitcafe</title>
    @include('partials.head-brand')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>sessionStorage.removeItem('keranjang-meja')</script>
</head>
<body class="min-h-screen font-sans antialiased bg-gc-bg text-gc-text">
<main class="mx-auto max-w-md px-5 py-8">
    <p class="font-mono text-sm text-gc-code">$ git status</p>
    <h1 class="mt-2 text-2xl font-bold">{{ $transaksi->meja }} · {{ $transaksi->nama_pelanggan }}</h1>
    <p class="font-mono text-sm text-gc-muted">{{ $transaksi->kode_transaksi }}</p>

    <div class="mt-6 rounded-card border border-gc-muted/15 bg-gc-surface p-5" role="status" aria-live="polite">
        @switch($transaksi->status)
            @case('bayar')
                <p class="text-sm text-gc-muted">Bayar tepat sejumlah</p>
                <p class="font-mono text-3xl font-bold text-gc-accent">{{ rupiah($transaksi->total_transaksi) }}</p>
                @if($qris)
                    <img src="{{ $qris }}" alt="QRIS gitcafe" class="mx-auto mt-4 w-full max-w-xs rounded-lg bg-white p-2">
                @else
                    <p class="mt-4 text-sm">QRIS belum tersedia. Silakan bayar di kasir dan sebutkan kode pesanan di atas.</p>
                @endif
                <p class="mt-4 text-sm text-gc-muted">Setelah bayar, tunggu sebentar: kasir mengecek pembayaran, lalu halaman ini berubah otomatis. Kalau ada kendala, tunjukkan halaman ini ke kasir.</p>
                @break
            @case('antri')
            @case('proses')
                <p class="text-lg font-bold">Pembayaran diterima ✓</p>
                <p class="mt-1 text-gc-muted">Pesanan sedang {{ $transaksi->status === 'proses' ? 'dibuat barista' : 'dalam antrian' }}. Kami antar ke {{ $transaksi->meja }}.</p>
                @break
            @case('selesai')
                <p class="text-lg font-bold">Pesanan selesai. Selamat menikmati!</p>
                @break
            @default
                <p class="text-lg font-bold">Pesanan dibatalkan.</p>
                <p class="mt-1 text-gc-muted">Hubungi kasir kalau kamu sudah membayar.</p>
        @endswitch
    </div>

    <ul class="mt-6 divide-y divide-gc-muted/15 text-sm">
        @foreach($transaksi->pesanan as $item)
            <li class="flex justify-between py-2 flex-wrap gap-3">
                <span>{{ $item['jumlah'] }}× {{ $item['nama'] }}@if($item['gratis'] ?? 0) <span class="text-gc-muted">({{ $item['gratis'] }} gratis)</span>@endif</span>
                <span class="font-mono">{{ rupiah($item['subtotal']) }}</span>
            </li>
        @endforeach
        @if($transaksi->diskon_nominal)
            <li class="flex justify-between py-2 text-gc-accent flex-wrap gap-3"><span>{{ $transaksi->diskon_jenis }}</span><span class="font-mono">-{{ rupiah($transaksi->diskon_nominal) }}</span></li>
        @endif
        <li class="flex justify-between py-2 font-bold flex-wrap gap-3"><span>Total</span><span class="font-mono">{{ rupiah($transaksi->total_transaksi) }}</span></li>
    </ul>
</main>
</body>
</html>
