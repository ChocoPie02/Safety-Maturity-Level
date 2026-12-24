<x-tata judul="Penilaian">
    <h1>Penilaian</h1>
    <p class="mt-3 max-w-[62ch]">Belum ada penilaian untuk Anda. Tugas muncul di sini setelah admin membuka periode penilaian.</p>
    @can('viewAny', \App\Models\MeasurementItem::class)
        <p class="mt-4"><a href="{{ route('standar') }}" class="inline-flex min-h-11 items-center text-tua2 underline">Baca standar penilaian SML</a></p>
    @endcan
</x-tata>
