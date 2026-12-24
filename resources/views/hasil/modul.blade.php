<x-tata :judul="$modul->name">
    <a href="{{ route('hasil') }}" class="inline-flex min-h-9 items-center text-tua2 underline">Semua dashboard</a>
    <h1>{{ $modul->name }}</h1>
    <p class="mt-3 max-w-[62ch]">Belum ada hasil. Dashboard terisi setelah kuesioner dan penilaian modul ini berjalan.</p>
    @if ($modul->slug === 'sml')
        <p class="mt-4"><a href="{{ route('standar') }}" class="inline-flex min-h-11 items-center text-tua2 underline">Baca standar penilaian SML</a></p>
    @endif
</x-tata>
