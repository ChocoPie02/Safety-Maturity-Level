<x-filament-panels::page>
    @if ($this->terbit())
        <iframe class="b-papan" src="{{ route('dashboard', [$this->kuesioner(), 'sisip' => 1]) }}" title="Dashboard {{ $this->kuesioner()->name }}"></iframe>
    @else
        <p class="b-kosong">Dashboard ini belum dipublikasikan, atau akun Anda belum punya izin melihatnya. Susunannya ada di Builder, bagian Dashboard.</p>
    @endif
</x-filament-panels::page>
