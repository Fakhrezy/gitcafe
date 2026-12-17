@php
    $link = 'rounded-lg px-2 py-1 text-gc-muted hover:text-gc-text focus:outline-none focus-visible:ring-2 focus-visible:ring-gc-accent';
    $diMenu = request()->routeIs('menu.publik');
@endphp
<header class="sticky top-0 z-40 border-b border-gc-muted/15 bg-gc-bg/85 backdrop-blur supports-[backdrop-filter]:bg-gc-bg/70">
<div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
    <a href="{{ route('home') }}" class="flex items-center gap-2 rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-gc-accent">
        <x-application-logo class="h-9 w-9" />
        <x-wordmark class="text-xl" />
    </a>
    <nav class="flex items-center gap-1 text-sm sm:gap-4">
        <a href="{{ route('menu.publik') }}" @if($diMenu) aria-current="page" @endif class="{{ $link }} {{ $diMenu ? '!text-gc-text font-bold' : '' }}">Menu</a>
        <a href="{{ route('home') }}#tempat" class="{{ $link }} hidden sm:inline">Tempat</a>
        <a href="{{ route('home') }}#program" class="{{ $link }} hidden sm:inline">Program</a>
        <x-theme-toggle />
        @auth
            <a href="{{ route('dashboard') }}" class="{{ $link }}">Dashboard</a>
        @else
            <a href="{{ route('login') }}" class="{{ $link }}">Login</a>
        @endauth
    </nav>
</div>
</header>
