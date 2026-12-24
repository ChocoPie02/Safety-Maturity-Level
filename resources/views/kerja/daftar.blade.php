<x-tata judul="Penilaian">
    <h1>Penilaian</h1>
    @if ($buka->isEmpty() && $tutup->isEmpty())
        <p class="mt-3 max-w-[62ch]">Belum ada penilaian untuk Anda. Tugas muncul di sini setelah admin membuka periode penilaian.</p>
    @endif
    @foreach (['Sedang dibuka' => $buka, 'Sudah ditutup' => $tutup] as $judul => $daftar)
        @if ($daftar->isNotEmpty())
            <h2 class="mt-8 text-2xl">{{ $judul }}</h2>
            <ul class="mt-3 border-t border-garis">
                @foreach ($daftar as $p)
                    <li><a href="{{ route('kerja.periode', $p) }}" class="block border-b border-garis px-3.5 py-4 hover:bg-abu">
                        <strong class="block font-rambu text-[1.35rem] font-semibold">{{ $p->nama }}, {{ $p->site->name }}</strong>
                        <span class="text-redup">{{ $p->mulai->translatedFormat('j M Y') }} sampai {{ $p->selesai->translatedFormat('j M Y') }}</span>
                    </a></li>
                @endforeach
            </ul>
        @endif
    @endforeach
    @can('viewAny', \App\Models\MeasurementItem::class)
        <p class="mt-6"><a href="{{ route('standar') }}" class="tautan">Baca standar penilaian SML</a></p>
    @endcan
</x-tata>
