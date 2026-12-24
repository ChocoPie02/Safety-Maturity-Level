@use(App\Enums\JenisBlok)
@php($tahan = $data->ditahan())
<x-tata :judul="$isi['judul']" :polos="$sisip">
    @unless ($sisip)<a href="{{ route('hasil') }}" class="tautan">Semua dashboard</a>@endunless
    <h1>{{ $isi['judul'] }}</h1>
    <p class="mt-1 text-redup">{{ implode(', ', array_filter([$k->name === $isi['judul'] ? null : $k->name, $tahan ? null : $data->jumlah().' jawaban'])) }}</p>
    @if ($saringan = $data->saringan())
        <form class="saring" method="get">
            @if ($draf)<input type="hidden" name="draf" value="1">@endif
            @if ($sisip)<input type="hidden" name="sisip" value="1">@endif
            @foreach ($saringan as $kunci => $s)
                <label>{{ $s['nama'] }}<select class="isian mt-1 font-normal" name="{{ $kunci }}" onchange="this.form.submit()"><option value="">{{ $s['semua'] }}</option>@foreach ($s['pilihan'] as $nilai => $label)<option value="{{ $nilai }}" @selected((string) $nilai === (string) $data->saring[$kunci])>{{ $label }}</option>@endforeach</select></label>
            @endforeach
            <noscript><button class="tombol">Terapkan</button></noscript>
        </form>
    @endif
    @if ($tahan)<p class="kabar mt-5">{{ $tahan }}</p>@endif
    <div class="papan">
        @foreach ($isi['blok'] as $b)
            @php($jenis = JenisBlok::tryFrom($b['jenis']))
            @continue($tahan && $jenis !== JenisBlok::Teks && ($b['ukuran'] ?? null) !== 'sml')
            @php($d = $data->hitung($b))
            <section @class(['blok', $b['lebar']]) aria-labelledby="blok-{{ $b['kunci'] }}">
                <h2 id="blok-{{ $b['kunci'] }}">{{ $b['judul'] }}</h2>
                @if (isset($d['pesan']))
                    <p class="text-redup">{{ $d['pesan'] }}</p>
                @elseif ($jenis === JenisBlok::Teks)
                    <p class="max-w-[75ch] whitespace-pre-line">{{ $b['isi'] ?? '' }}</p>
                @elseif ($jenis === JenisBlok::Angka)
                    <p class="angka-besar">{{ angka($d['nilai'], $d['desimal']) }}{{ $d['satuan'] }}</p>
                    @if ($b['target'] ?? null)
                        @php($beda = round($d['nilai'], $d['desimal']) - $b['target'])
                        <p @class(['font-semibold', 'text-bahaya' => $beda < 0])>{{ $beda < 0 ? 'Kurang '.angka(-$beda, $d['desimal']).$d['satuan'].' dari target' : 'Sudah mencapai target' }} {{ angka($b['target'], $d['desimal']) }}{{ $d['satuan'] }}</p>
                    @endif
                    @if (isset($d['n']) && $b['ukuran'] !== 'jumlah')<p class="text-redup">Dari {{ $d['n'] }} jawaban.</p>@endif
                @elseif ($jenis === JenisBlok::Radar)
                    <div class="grid items-center gap-x-8 gap-y-3 sm:grid-cols-[minmax(0,240px)_1fr]">
                        <x-grafik.radar :target="null" :titik="array_map(fn ($x, $i) => ['label' => (string) ($i + 1), 'persen' => $x['nilai'] === null ? null : $x['nilai'] / 5 * 100], $d['baris'], array_keys($d['baris']))"/>
                        <ol class="border-t border-garis">@foreach ($d['baris'] as $x)<li class="flex justify-between gap-4 border-b border-garis py-2"><span><b class="font-rambu">{{ $loop->iteration }}</b> {{ $x['label'] }}</span><b class="font-rambu">{{ $x['nilai'] === null ? 'Disamarkan' : angka($x['nilai']) }}</b></li>@endforeach</ol>
                    </div>
                @elseif ($jenis === JenisBlok::Tren)
                    <x-grafik.tren :titik="$d['baris']" :min="$d['min']" :maks="$d['maks']" :desimal="$d['desimal']" :satuan="$d['satuan'] ?? ''"/>
                @elseif ($jenis === JenisBlok::Tabel)
                    <div class="gulir"><table class="tabel"><thead><tr><th>{{ $d['kepala'] }}</th><th class="text-right!">Jawaban</th>@if ($d['rata'])<th class="text-right!">Rata-rata</th>@endif</tr></thead>
                        <tbody>@foreach ($d['baris'] as $x)<tr><td>{{ $x['label'] }}</td><td class="text-right!">{{ $x['n'] }}</td>@if ($d['rata'])<td class="text-right! font-semibold">{{ angka($x['nilai']) }}</td>@endif</tr>@endforeach</tbody></table></div>
                @elseif ($jenis === JenisBlok::Sebaran)
                    <x-grafik.batang :baris="array_map(fn ($x) => [...$x, 'tulis' => $x['n'].' ('.round($x['nilai']).'%)'], $d['baris'])"/>
                @else
                    <x-grafik.batang :baris="array_map(fn ($x) => [...$x, 'tulis' => $x['nilai'] === null ? 'Disamarkan' : null], $d['baris'])" :maks="$d['maks']" :desimal="2" :satuan="$d['satuan'] ?? ''" :target="$b['target'] ?? null"/>
                    @if ($b['target'] ?? null)<p class="kunci mt-2"><span class="chip"><i class="garis-target"></i>Target {{ angka($b['target']) }}</span></p>@endif
                @endif
                @if ($d['sisa'] ?? 0)<p class="mt-2 text-[.95rem] text-redup">{{ $d['sisa'] }} jawaban lain berasal dari kelompok kecil, jadi tidak dirinci.</p>@endif
            </section>
        @endforeach
    </div>
</x-tata>
