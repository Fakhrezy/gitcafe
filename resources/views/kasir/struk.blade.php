<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk {{ $transaksi->kode_transaksi }} — gitcafe</title>
    @include('partials.head-brand')
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            @page { size: 80mm auto; margin: 4mm; }
            body { background: #fff !important; color: #000 !important; }
            .struk { box-shadow: none !important; background: #fff !important; color: #000 !important; padding: 0 !important; }
            .struk * { color: #000 !important; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="min-h-screen bg-gc-bg py-8 font-mono text-sm text-gc-text">
    <div class="struk mx-auto w-full max-w-sm rounded-[1.5rem] bg-gc-surface p-6 shadow-2xl shadow-black/30">
        <div class="text-center">
            <x-wordmark class="text-2xl" />
            <p class="text-gc-muted">Commit kopimu, push idemu.</p>
        </div>

        <div class="mt-5 border-t border-dashed border-gc-muted/40 pt-4">
            <p><span class="text-gc-code">$</span> git show {{ $transaksi->kode_transaksi }}</p>
            <p class="text-gc-muted">Date: {{ $transaksi->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</p>
            @if($transaksi->nama_pelanggan)
                <p class="text-gc-muted">Author: {{ $transaksi->nama_pelanggan }}</p>
            @endif
        </div>

        <ul class="mt-4 space-y-2 border-t border-dashed border-gc-muted/40 pt-4">
            @foreach($transaksi->pesanan as $item)
                <li>
                    <p>{{ $item['nama'] ?? $item['nama_menu'] ?? 'Menu' }}</p>
                    <p class="flex justify-between text-gc-muted">
                        <span>{{ $item['jumlah'] }} × {{ rupiah($item['harga']) }}</span>
                        <span>{{ rupiah($item['harga'] * $item['jumlah']) }}</span>
                    </p>
                    @if(($item['gratis'] ?? 0) > 0)
                        <p class="text-gc-code">+ {{ $item['gratis'] }} gratis</p>
                    @endif
                </li>
            @endforeach
        </ul>

        <dl class="mt-4 space-y-1 border-t border-dashed border-gc-muted/40 pt-4">
            <div class="flex justify-between"><dt>Subtotal</dt><dd>{{ rupiah($transaksi->subtotal ?: $transaksi->total_transaksi) }}</dd></div>
            @if($transaksi->diskon_nominal > 0)
                <div class="flex justify-between text-gc-code"><dt>Potongan</dt><dd>-{{ rupiah($transaksi->diskon_nominal) }}</dd></div>
                <p class="text-gc-muted"># {{ $transaksi->diskon_jenis }}</p>
            @endif
            <div class="flex justify-between pt-1 text-base font-semibold"><dt>Total</dt><dd class="text-gc-accent">{{ rupiah($transaksi->total_transaksi) }}</dd></div>
        </dl>

        @if($transaksi->pelanggan)
            <div class="mt-4 border-t border-dashed border-gc-muted/40 pt-4">
                <p><span class="text-gc-code">$</span> git log --stempel</p>
                @if($transaksi->stempel_ditukar)
                    <p class="text-gc-code">-{{ $transaksi->stempel_ditukar }} ditukar 1 minuman gratis</p>
                @endif
                <p class="text-gc-code">+{{ $transaksi->stempel_didapat }} stempel</p>
                <p class="text-gc-muted">commit history: {{ $transaksi->pelanggan->stempel }} stempel. {{ $transaksi->pelanggan->bisa_tukar ? 'Ada 1 minuman gratis siap ditukar.' : 'Kumpulkan ' . \App\Models\Pelanggan::STEMPEL_PER_REWARD . ', dapat 1 minuman gratis.' }}</p>
            </div>
        @endif

        <p class="mt-6 text-center text-gc-muted">Makasih udah mampir. Jangan lupa push idemu.</p>
    </div>

    <div class="no-print mt-6 flex justify-center gap-3 font-sans">
        <button type="button" onclick="window.print()" class="rounded-full bg-gc-accent px-5 py-2 font-bold text-gc-bg focus:outline-none focus-visible:ring-2 focus-visible:ring-gc-text">Cetak struk</button>
        <a href="{{ route('kasir.dashboard') }}" class="rounded-full border border-gc-muted/40 px-5 py-2 font-bold hover:border-gc-accent focus:outline-none focus-visible:ring-2 focus-visible:ring-gc-accent">Kembali ke kasir</a>
    </div>
</body>
</html>
