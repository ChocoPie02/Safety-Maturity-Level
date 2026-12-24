<x-tata :judul="$modul->name">
    <a href="{{ route('hasil') }}" class="tautan">Semua dashboard</a>
    <h1>{{ $modul->name }}</h1>
    @if ($modul->slug === 'sml')
        @if ($periode->isEmpty())
            <p class="mt-3 max-w-[62ch]">Belum ada hasil. Skornya muncul setelah periode penilaian {{ auth()->user()->peran() === \App\Enums\Peran::Viewer ? 'dipublikasikan' : 'dibuka' }}.</p>
        @else
            <div class="gulir mt-6"><table class="tabel">
                <thead><tr><th>Periode</th><th>Site</th><th class="text-right!">Skor</th><th>Kategori</th></tr></thead>
                <tbody>
                    @foreach ($periode as $p)
                        <tr><td><a class="font-semibold text-tua2 underline underline-offset-3" href="{{ route('hasil.periode', $p) }}">{{ $p->nama }}</a><span class="block text-[.95rem] text-redup">{{ $p->selesai->translatedFormat('j M Y') }}</span></td>
                            <td>{{ $p->site->name }}</td><td class="text-right! font-semibold">{{ $p->hasilBerlaku ? angka($p->hasilBerlaku->persen).'%' : '' }}</td>
                            <td>@if ($p->hasilBerlaku)<x-kategori :level="$p->hasilBerlaku->level"/>@else<span class="cap m-0!">{{ $p->status === \App\Enums\StatusPeriode::Dibuka ? 'Masih dinilai' : 'Belum dipublikasikan' }}</span>@endif</td></tr>
                    @endforeach
                </tbody>
            </table></div>
        @endif
        @can('viewAny', \App\Models\MeasurementItem::class)<p class="mt-5"><a href="{{ route('standar') }}" class="tautan">Baca standar penilaian SML</a></p>@endcan
    @elseif ($dashboard->isEmpty())
        <p class="mt-3 max-w-[62ch]">Belum ada dashboard yang dipublikasikan di modul ini. Admin menyusunnya di Builder tiap kuesioner.</p>
    @endif
    @if ($dashboard->isNotEmpty())
        @if ($modul->slug === 'sml')<h2 class="judul-bagian">Dashboard kuesioner</h2>@endif
        <ul class="mt-6 border-t border-garis">@foreach ($dashboard as $k)<li><a href="{{ route('dashboard', $k) }}" class="flex min-h-[64px] items-center border-b border-garis px-3.5 font-rambu text-[1.35rem] font-semibold hover:bg-abu">{{ $k->name }}</a></li>@endforeach</ul>
    @endif
</x-tata>
