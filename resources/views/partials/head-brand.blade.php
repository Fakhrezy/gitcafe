{{-- Dipasang di <head> setiap layout: font, favicon, dan tema (gelap default, tanpa kedip). --}}
<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
<script>
    document.documentElement.classList.toggle('dark', localStorage.getItem('theme') !== 'light');
    window.toggleTheme = function () {
        const dark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('theme', dark ? 'dark' : 'light');
    };
</script>
