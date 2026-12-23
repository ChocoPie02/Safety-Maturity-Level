<x-tata :judul="$modul->name">
    <a href="{{ route('hasil') }}" class="inline-flex min-h-9 items-center text-tua2 underline">Semua dashboard</a>
    <h1>{{ $modul->name }}</h1>
    <p class="mt-3 max-w-[62ch]">Belum ada hasil. Dashboard terisi setelah kuesioner dan penilaian modul ini berjalan.</p>
</x-tata>
