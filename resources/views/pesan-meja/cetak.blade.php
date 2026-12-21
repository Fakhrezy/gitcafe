<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak QR · {{ $mejas->count() === 1 ? $mejas->first()->nama : 'Semua meja' }} · gitcafe</title>
    @include('partials.head-brand')
    @vite(['resources/css/app.css'])
    <style>
        @page { size: A6 portrait; margin: 8mm; }
        @media print { .kartu { break-after: page; } .kartu:last-child { break-after: auto; } }
    </style>
</head>
<body class="bg-gray-100 text-gray-900 print:bg-white" onload="window.print()">
    <div class="flex items-center justify-center gap-3 p-4 print:hidden">
        <button type="button" onclick="window.print()" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">Cetak lagi</button>
        <a href="{{ route('meja.qr') }}" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">Kembali</a>
    </div>

    @foreach($mejas as $m)
        <section class="kartu mx-auto mb-6 flex max-w-sm flex-col items-center rounded-2xl bg-white p-8 text-center shadow print:mb-0 print:max-w-none print:rounded-none print:p-0 print:shadow-none">
            <p class="text-2xl font-bold tracking-wordmark">gitcafe</p>
            <p class="mt-1 text-sm text-gray-500">Scan untuk pesan &amp; bayar QRIS</p>
            <img src="{{ $m->svg }}" alt="QR pesan {{ $m->nama }}" class="my-4 w-full max-w-[260px]">
            <p class="text-4xl font-bold">{{ $m->nama }}</p>
            <p class="mt-2 text-xs text-gray-500">Pesan dari HP · bayar QRIS · pesanan diantar ke meja</p>
        </section>
    @endforeach
</body>
</html>
