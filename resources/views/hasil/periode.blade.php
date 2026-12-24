@use(App\Enums\StatusPeriode)
@use(App\Enums\StatusProgram)
@use(App\Penilaian\Banding)
@use(App\Penilaian\Program)
@use(App\Skor\MaturityLevel)
@php
    $terbit = $p->status === StatusPeriode::Terbit;
    $level = $h['level'] ? MaturityLevel::from($h['level']) : null;
    $naik = $level ? MaturityLevel::tryFrom($level->value + 1) : null;
    $par = collect($h['indikator'])->flatMap(fn ($i) => array_map(fn ($x) => [...$x, 'asal' => $i['asal']], $i['parameter']));
    $batang = $par->sortBy(fn ($x) => $x['persen'] ?? 999)->map(fn ($x) => [
        'kode' => $x['kode'], 'label' => $x['nama'], 'nilai' => $x['persen'], 'warna' => $x['level'] ? MaturityLevel::from($x['level'])->warna() : null, 'alamat' => route('hasil.parameter', [$p, $x['kode']]),
        'tulis' => $x['persen'] === null ? ($x['kosong'] ? 'Kosong' : 'N/A') : null,
        'catatan' => collect($x['item'])->contains(fn ($i) => Banding::item($i)) ? 'Kuesioner berbeda jauh' : null,
    ])->values()->all();
@endphp
<x-tata :judul="$p->nama" lebar>
    <section class="puncak"><div class="isi-lebar">
        <a href="{{ route('hasil.modul', 'sml') }}" class="tautan text-white!">Safety Maturity Level</a>
        <h1>{{ $level ? "{$p->site->name} berada di kategori {$level->name}" : "{$p->site->name} belum punya skor" }}</h1>
        <p class="mt-2 max-w-[70ch] text-[1.1rem]">
            {{ $p->nama }}, {{ $p->mulai->translatedFormat('j M Y') }} sampai {{ $p->selesai->translatedFormat('j M Y') }}.
            @if ($naik)Perlu {{ angka([2 => 50, 3 => 70, 4 => 80, 5 => 90][$naik->value] - $h['persen']) }} poin lagi untuk naik ke {{ $naik->name }}.@endif
            {{ $h['butir']['terisi'] }} dari {{ $h['butir']['total'] }} butir terisi{{ $h['butir']['na'] ? ", {$h['butir']['na']} di antaranya N/A" : '' }}.
        </p>
        @if (! $terbit || $h['sementara'])
            <p class="mt-3 inline-block rounded-sm bg-kuning px-2.5 py-1 font-semibold text-tinta">{{ ! $terbit ? 'Sementara: hasil ini belum dipublikasikan.' : 'Dipublikasikan sebelum semua butir lengkap.' }}</p>
        @endif
        @if ($terbit && $p->hasilBerlaku?->alasan)<p class="mt-2 max-w-[70ch]">Alasannya: {{ $p->hasilBerlaku->alasan }}</p>@endif
        @if ($level)
            <x-grafik.profil :persen="$h['persen']" class="max-sm:hidden"/>
            <x-grafik.profil :persen="$h['persen']" :lebar="360" :tinggi="250" class="sm:hidden"/>
        @endif
    </div></section>

    <div class="isi-lebar pb-12">
        <p class="mt-6 flex flex-wrap gap-3">
            <a class="kedua" href="{{ route('hasil.pdf', $p) }}">Unduh PDF</a>
            @can('unduhRekap', $p)<a class="kedua" href="{{ route('hasil.rekap', $p) }}">Unduh Excel</a>@endcan
        </p>

        <h2 class="judul-bagian">Empat indikator</h2>
        <div class="grid items-center gap-x-14 gap-y-4 md:grid-cols-[280px_1fr]">
            <x-grafik.radar :titik="array_map(fn ($i) => ['label' => $i['kode'], 'persen' => $i['persen']], count($h['indikator']) > 2 ? $h['indikator'] : [...$h['indikator'], ...array_fill(0, 3 - count($h['indikator']), ['kode' => '', 'persen' => null])])"/>
            <div class="gulir"><table class="tabel">
                <thead><tr><th>Indikator</th><th class="text-right!">Bobot</th><th class="text-right!">Skor</th><th>Kategori</th></tr></thead>
                <tbody>@foreach ($h['indikator'] as $i)<tr><td>{{ $i['kode'] }}. {{ $i['nama'] }}@if ($i['asal'])<span class="block text-[.95rem] text-redup">Dari {{ $i['asal']['periode'] }}, {{ Carbon\Carbon::parse($i['asal']['tanggal'])->translatedFormat('j M Y') }}</span>@endif</td>
                    <td class="text-right!">{{ angka($i['bobot'] * 100, 0) }}%</td><td class="text-right! font-semibold">{{ angka($i['persen']) }}</td><td><x-kategori :level="$i['level']"/></td></tr>@endforeach</tbody>
            </table></div>
        </div>
        <p class="mt-2 text-[.95rem] text-redup">Garis tebal pada radar adalah target {{ angka(Program::TARGET, 0) }}%.</p>

        <h2 class="judul-bagian">{{ $par->count() }} parameter, dari yang terlemah</h2>
        <p class="kunci">@foreach (MaturityLevel::cases() as $l)<x-kategori :level="$l->value"/>@endforeach<span class="chip"><i class="garis-target"></i>Target {{ angka(Program::TARGET, 0) }}%</span></p>
        <x-grafik.batang :baris="$batang" :target="Program::TARGET" class="luas"/>
        <p class="mt-2 text-[.95rem] text-redup">Tekan satu parameter untuk melihat item, cara menilai, dan buktinya.</p>

        @if (count($tren) > 1)
            <h2 class="judul-bagian">Tren {{ $p->site->name }}</h2>
            <x-grafik.tren :titik="$tren" satuan="%"/>
        @endif

        @if ($banding['metode'])
            <h2 class="judul-bagian">Kuesioner dibanding cara lain</h2>
            <p class="max-w-[70ch]">Hanya item yang dinilai dengan kedua cara, skala 1 sampai 5. Kuesioner yang jauh lebih tinggi bisa berarti pekerja menilai keadaan lebih baik daripada yang ditemukan assessor.</p>
            <div class="gulir mt-3"><table class="tabel">
                <thead><tr><th>Cara lain</th><th class="text-right!">Item sama</th><th class="text-right!">Kuesioner</th><th class="text-right!">Cara lain</th><th class="text-right!">Berbeda 1,0 atau lebih</th></tr></thead>
                <tbody>@foreach ($banding['metode'] as $b)<tr><td>{{ $b['metode'] }}</td><td class="text-right!">{{ $b['item'] }}</td><td class="text-right!">{{ angka($b['kuesioner']) }}</td><td class="text-right!">{{ angka($b['lain']) }}</td><td class="text-right! font-semibold">{{ $b['jauh'] }}</td></tr>@endforeach</tbody>
            </table></div>
            @if (count($banding['kelompok']) > 1)<p class="mt-3">Rata-rata kuesioner: {{ collect($banding['kelompok'])->map(fn ($k, $n) => "$n ".angka($k['rata']))->implode(', ') }}. Kelompok dengan responden lebih banyak lebih menentukan rata-rata gabungannya.</p>@endif
            @if ($banding['beda'])
                <details class="mt-3"><summary class="tautan">Lihat {{ count($banding['beda']) }} perbedaan terbesar</summary>
                    <ul class="border-t border-garis">@foreach ($banding['beda'] as $b)<li class="grid gap-x-4 border-b border-garis py-2.5 sm:grid-cols-[1fr_auto]"><span><strong class="font-semibold">{{ $b['kode'] }}</strong> {{ $b['nama'] }}</span><span class="text-redup">Kuesioner {{ angka($b['kuesioner'], 1) }}, {{ mb_strtolower($b['metode']) === 'fgd' ? 'FGD' : mb_strtolower($b['metode']) }} {{ angka($b['lain'], 1) }}</span></li>@endforeach</ul>
                </details>
            @endif
        @endif

        <h2 class="judul-bagian">Program perbaikan</h2>
        @if ($program->isEmpty())
            <p>{{ $terbit ? 'Tidak ada parameter di bawah '.angka(Program::TARGET, 0).'%.' : 'Programnya disusun otomatis saat hasil dipublikasikan.' }}</p>
        @else
            <p class="max-w-[70ch]">Untuk parameter di bawah {{ angka(Program::TARGET, 0) }}%. Yang paling atas paling menaikkan skor jika diperbaiki, bukan yang skornya paling rendah.</p>
            <ol class="mt-3 border-t border-garis">
                @foreach ($program as $x)
                    <li id="program-{{ $x->id }}" class="grid scroll-mt-4 gap-x-8 gap-y-2 border-b border-garis py-4 md:grid-cols-[1fr_250px]">
                        <div><h3 class="font-rambu text-[1.25rem] leading-tight font-semibold">{{ $x->parameter->code }} {{ $x->parameter->name }}</h3>
                            <p class="mt-1.5 whitespace-pre-line">{{ $x->tindakan }}</p>
                            @if ($x->catatan)<p class="mt-1.5 text-redup">Catatan: {{ $x->catatan }}</p>@endif</div>
                        <div><p><strong class="font-rambu text-[1.3rem]">+{{ angka($x->dampak) }}</strong> poin jika mencapai {{ angka(Program::TARGET, 0) }}%</p>
                            <p @class(['font-semibold text-bahaya' => $x->terlambat()])>{{ $x->sebutanStatus() }}{{ $x->tenggat ? ', tenggat '.$x->tenggat->translatedFormat('j M Y') : '' }}</p>
                            <p class="text-redup">{{ $x->penanggung_jawab ?? 'Belum ada penanggung jawab' }}</p></div>
                        @can('update', $p)
                            <details class="md:col-span-2" @if ($errors->any() && old('program') == $x->id) open @endif><summary class="tautan">Ubah program</summary>
                                <form method="post" action="{{ route('hasil.program', [$p, $x]) }}" class="grid max-w-[720px] gap-3 pb-2 sm:grid-cols-3">@csrf @method('put')<input type="hidden" name="program" value="{{ $x->id }}">
                                    <label class="font-semibold sm:col-span-3">Tindakan<textarea class="isian mt-1 font-normal" name="tindakan" rows="4" required maxlength="4000">{{ $x->tindakan }}</textarea></label>
                                    <label class="font-semibold">Penanggung jawab<input class="isian mt-1 font-normal" name="penanggung_jawab" value="{{ $x->penanggung_jawab }}" maxlength="160"></label>
                                    <label class="font-semibold">Tenggat<input class="isian mt-1 font-normal" type="date" name="tenggat" value="{{ $x->tenggat?->format('Y-m-d') }}"></label>
                                    <label class="font-semibold">Status<select class="isian mt-1 font-normal" name="status">@foreach (StatusProgram::cases() as $s)<option value="{{ $s->value }}" @selected($s === $x->status)>{{ $s->getLabel() }}</option>@endforeach</select></label>
                                    <label class="font-semibold sm:col-span-3">Catatan<textarea class="isian mt-1 font-normal" name="catatan" rows="2" maxlength="2000">{{ $x->catatan }}</textarea></label>
                                    <button class="tombol justify-self-start">Simpan program</button>
                                </form>
                            </details>
                        @endcan
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
</x-tata>
