<x-filament-panels::page>
    <p class="b-kecil">Link hanya terlihat di halaman ini, setelah login. Bagikan langsung ke responden yang dituju. Tidak ada halaman publik yang mendaftar kuesioner.</p>
    {{ $this->table }}
    @vite('resources/js/qr.js')
</x-filament-panels::page>
