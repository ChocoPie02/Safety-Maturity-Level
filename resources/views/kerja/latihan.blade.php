<x-tata :judul="$l->nama">
    <a href="{{ route('kerja.periode', $l->period_id) }}" class="tautan">{{ $l->periode->nama }}</a>
    <h1>{{ $l->nama }}</h1>
    <p class="mt-3 max-w-[66ch]">Latihan menyamakan persepsi. Hasilnya tidak ikut dihitung ke skor periode.</p>
    @if (! $baris)
        <ul class="mt-6 border-t border-garis">
            @foreach ([$l->a, $l->b] as $u)<li class="border-b border-garis px-3.5 py-3">{{ $u->name }}: {{ $isian->get($u->id)?->terkirim() ? 'sudah mengirim' : 'belum mengirim' }}</li>@endforeach
        </ul>
        <p class="mt-4 text-redup">Perbandingan muncul setelah keduanya mengirim, supaya penilaiannya tetap terpisah.</p>
    @else
        @php $beda = collect($baris)->where('beda', true)->count() @endphp
        <p class="mt-5 font-semibold">{{ $beda ? "$beda butir berbeda 2 tingkat atau lebih. Bahas dahulu sebelum menilai di lapangan." : 'Tidak ada butir yang berbeda 2 tingkat atau lebih.' }}</p>
        <div class="mt-3 overflow-x-auto"><table class="tabel">
            <thead><tr><th>Item</th><th>{{ $l->a->name }}</th><th>{{ $l->b->name }}</th></tr></thead>
            <tbody>
                @foreach (collect($baris)->sortByDesc('beda') as $x)
                    <tr @class(['beda' => $x['beda']])><td><strong class="font-semibold">{{ $x['butir']->item->code }}</strong> {{ $x['butir']->item->name }} <span class="block text-[.95rem] text-redup">{{ $x['butir']->judul() }}{{ $x['beda'] ? '. Perlu dibahas.' : '' }}</span></td>
                        @foreach (['a', 'b'] as $k)<td class="align-top"><strong>{{ $x[$k]?->na ? 'N/A' : $x[$k]?->skor }}</strong><span class="block text-[.95rem] text-redup">{{ $x[$k]?->catatan }}</span></td>@endforeach</tr>
                @endforeach
            </tbody>
        </table></div>
    @endif
</x-tata>
