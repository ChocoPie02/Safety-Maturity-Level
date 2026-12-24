@use(App\Enums\Metode)
@use(App\Penilaian\Banding)
@use(App\Services\EksporJawaban)
<x-tata :judul="$x['kode'].' '.$x['nama']">
    <a href="{{ route('hasil.periode', $p) }}" class="tautan">{{ $p->nama }}, {{ $p->site->name }}</a>
    <h1>{{ $x['kode'] }} {{ $x['nama'] }}</h1>
    <p class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-1">
        @if ($x['persen'] !== null)<strong class="font-rambu text-[2rem] leading-tight">{{ angka($x['persen']) }}%</strong><x-kategori :level="$x['level']"/>@else<strong>{{ $x['kosong'] ? 'Belum ada skor' : 'Tidak berlaku di periode ini, jadi bobotnya tidak ikut dihitung' }}</strong>@endif
        <span class="text-redup">Bobot {{ angka($x['bobot'] * 100, 0) }}%{{ $x['kosong'] ? ", {$x['kosong']} butir masih kosong" : '' }}</span>
    </p>
    @if ($x['asal'])<p class="mt-2">Indikator ini tidak dinilai pada periode ini. Skornya dari {{ $x['asal']['periode'] }}.</p>@endif
    @if ($program)<div class="kabar mt-5"><strong class="font-semibold">Program perbaikan</strong><p class="mt-1 whitespace-pre-line">{{ $program->tindakan }}</p></div>@endif

    <h2 class="judul-bagian">{{ count($x['item']) }} item</h2>
    <div class="border-t border-garis">
        @foreach (collect($x['item'])->sortBy(fn ($i) => $i['persen'] ?? 999) as $i)
            <details class="border-b border-garis" id="item-{{ $i['kode'] }}">
                <summary class="grid min-h-[60px] cursor-pointer grid-cols-[1fr_auto] items-center gap-4 px-2 py-3 hover:bg-abu">
                    <span><strong class="font-semibold">{{ $i['kode'] }}</strong> {{ $i['nama'] }}</span>
                    <span class="font-rambu text-[1.15rem] font-semibold">{{ $i['persen'] === null ? ($i['kosong'] ? 'Kosong' : 'N/A') : angka($i['persen'], 1).'%' }}</span>
                </summary>
                <div class="px-2 pb-5">
                    <x-grafik.batang :maks="5" :desimal="2" class="max-w-[640px]" :baris="collect(Metode::cases())->filter(fn ($m) => isset($i['metode'][$m->value]))->map(function ($m) use ($i) {
                        $d = $i['metode'][$m->value];
                        $kecil = $m === Metode::Kuesioner && $d['n'] > 0 && $d['n'] < EksporJawaban::MINIMAL;

                        return ['label' => $m->getLabel(), 'nilai' => $kecil ? null : $d['rata'], 'tulis' => $kecil ? 'Disamarkan' : ($d['rata'] === null ? ($d['na'] ? 'N/A' : 'Kosong') : null),
                            'catatan' => $kecil ? 'Kurang dari '.EksporJawaban::MINIMAL.' jawaban' : ($m === Metode::Kuesioner && $d['kelompok'] ? collect($d['kelompok'])->map(fn ($k, $n) => App\Enums\KelompokSasaran::from($n)->getLabel().' '.angka($k['rata'], 1))->implode(', ') : null)];
                    })->values()->all()"/>
                    @foreach (Banding::item($i) as $b)<p class="mt-2 font-semibold">Kuesioner {{ angka(abs($b['selisih']), 1) }} lebih {{ $b['selisih'] > 0 ? 'tinggi' : 'rendah' }} daripada {{ $b['metode'] === 'FGD' ? 'FGD' : mb_strtolower($b['metode']) }}.</p>@endforeach
                    @foreach ($bukti->get($i['kode'], []) as $s)
                        <div class="mt-3 border-l-4 border-garis pl-3.5">
                            <p><strong class="font-semibold">{{ $s->isian->judul() }}: {{ $s->na ? 'N/A' : $s->skor }}</strong> <span class="text-redup">{{ $s->isian->tanggal->translatedFormat('j M Y') }}{{ $s->isian->lokasi ? ", {$s->isian->lokasi}" : '' }}</span></p>
                            @if ($s->catatan)<p class="whitespace-pre-line">{{ $s->catatan }}</p>@endif
                            @if ($s->alasan_ganti)<p class="text-redup">Skor otomatis {{ $s->skor_otomatis ?? 'tidak ada' }}, diganti karena: {{ $s->alasan_ganti }}</p>@endif
                            @foreach ($s->bukti as $b)<p><a class="tautan" href="{{ $b->dokumen->alamat() }}" target="_blank" rel="noopener noreferrer">{{ $b->dokumen->judul }}</a></p>@endforeach
                            @if ($s->foto->isNotEmpty())<div class="kisi">@foreach ($s->foto as $f)<a href="{{ route('kerja.foto', $f) }}" target="_blank" rel="noopener"><img src="{{ route('kerja.foto', $f) }}" alt="Foto bukti {{ $loop->iteration }}" loading="lazy"></a>@endforeach</div>@endif
                        </div>
                    @endforeach
                    @if ($rubrik[$i['kode']] ?? null)<details class="mt-3"><summary class="tautan">Rubrik yang dipakai</summary><ol class="list-decimal space-y-1.5 pl-6">@foreach ($rubrik[$i['kode']] as $r)<li class="whitespace-pre-line">{{ $r }}</li>@endforeach</ol></details>@endif
                </div>
            </details>
        @endforeach
    </div>
</x-tata>
