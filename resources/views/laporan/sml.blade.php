@use(App\Penilaian\Program)
@use(App\Skor\MaturityLevel)
@php
    $level = $h['level'] ? MaturityLevel::from($h['level']) : null;
    $par = collect($h['indikator'])->flatMap(fn ($i) => $i['parameter']);
    $kategori = fn (?int $l) => $l ? '<span class="kotak" style="background:'.MaturityLevel::from($l)->warna().'"></span> '.MaturityLevel::from($l)->name : '-';
@endphp
<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>Laporan SML {{ $p->site->name }}</title>
<style>
    @foreach ([['Barlow', 'normal', 'Barlow-Regular'], ['Barlow', 'bold', 'Barlow-SemiBold'], ['Rambu', 'bold', 'BarlowSemiCondensed-Bold']] as [$f, $w, $b])
    @font-face { font-family: '{{ $f }}'; font-weight: {{ $w }}; font-style: normal; src: url('file://{{ resource_path("huruf/$b.ttf") }}') format('truetype'); }
    @endforeach
    @page { margin: 36pt 36pt 48pt; }
    body { font: 10pt/1.35 Barlow; color: #14262a; margin: 0; }
    h1, h2, h3 { font-family: Rambu; font-weight: bold; margin: 0; line-height: 1.1; }
    h1 { font-size: 22pt; } h2 { font-size: 15pt; margin: 20pt 0 6pt; page-break-after: avoid; } h3 { font-size: 11.5pt; }
    p { margin: 0 0 5pt; } .redup { color: #51646a; } .kanan { text-align: right; }
    .puncak { background: {{ $warna }}; color: #fff; padding: 16pt 18pt; margin-bottom: 8pt; }
    .puncak td { border: 0; padding: 0; vertical-align: middle; }
    .skor { font: bold 40pt/1 Rambu; text-align: right; } .skor small { font-size: 14pt; display: block; }
    .tanda { background: #ffc20e; color: #14262a; padding: 5pt 9pt; font-weight: bold; margin-bottom: 6pt; }
    table { width: 100%; border-collapse: collapse; } tr { page-break-inside: avoid; }
    th { text-align: left; font-weight: normal; color: #51646a; font-size: 9pt; } thead { display: table-header-group; }
    th, td { border-bottom: .6pt solid #c9d4d3; padding: 4pt 5pt; vertical-align: top; } th.kanan { text-align: right; }
    .kotak { display: inline-block; width: 8pt; height: 8pt; }
    .jalur { position: relative; height: 8pt; background: #e2e9e8; margin-top: 3pt; } .jalur div { height: 8pt; }
    .jalur .target { position: absolute; top: -2pt; width: 1.2pt; height: 12pt; background: #14262a; left: {{ Program::TARGET }}%; }
    .baris { white-space: pre-line; } .logo { height: 34pt; } .ttd td { height: 70pt; width: 33%; border: .6pt solid #c9d4d3; }
</style></head><body>
<div class="puncak"><table><tr><td>
    @if ($logo)<img src="{{ $logo }}" class="logo" alt=""><br>@endif
    <p>Laporan Safety Maturity Level</p><h1>{{ $p->site->name }}</h1>
    <p style="margin-top:6pt">{{ $p->nama }}, {{ $p->mulai->translatedFormat('j F Y') }} sampai {{ $p->selesai->translatedFormat('j F Y') }}</p>
</td><td class="skor" style="width:150pt">{{ $h['persen'] === null ? '-' : angka($h['persen']).'%' }}<small>{{ $level->name ?? 'Belum ada skor' }}</small></td></tr></table></div>
@if ($p->status !== App\Enums\StatusPeriode::Terbit)<p class="tanda">Sementara: hasil ini belum dipublikasikan.</p>
@elseif ($h['sementara'])<p class="tanda">Dipublikasikan sebelum semua butir lengkap. Alasannya: {{ $p->hasilBerlaku?->alasan }}</p>@endif
<p>{{ $h['butir']['terisi'] }} dari {{ $h['butir']['total'] }} butir terisi{{ $h['butir']['na'] ? ", {$h['butir']['na']} di antaranya N/A" : '' }}. Kategori: @foreach (MaturityLevel::cases() as $l){{ $l->name }} {{ $l->batas() }}{{ $loop->last ? '.' : '; ' }}@endforeach</p>

<h2>Empat indikator</h2>
<table><thead><tr><th>Indikator</th><th class="kanan">Bobot</th><th class="kanan">Skor</th><th style="width:80pt">Kategori</th></tr></thead><tbody>
@foreach ($h['indikator'] as $i)<tr><td>{{ $i['kode'] }}. {{ $i['nama'] }}@if ($i['asal'])<br><span class="redup">Dari {{ $i['asal']['periode'] }}</span>@endif</td><td class="kanan">{{ angka($i['bobot'] * 100, 0) }}%</td><td class="kanan"><b>{{ angka($i['persen']) }}</b></td><td>{!! $kategori($i['level']) !!}</td></tr>@endforeach
</tbody></table>

<h2>Parameter, dari yang terlemah</h2>
<p class="redup">Garis tegak menunjukkan target {{ angka(Program::TARGET, 0) }}%.</p>
<table><tbody>
@foreach ($par->sortBy(fn ($x) => $x['persen'] ?? 999) as $x)<tr><td style="width:26pt"><b>{{ $x['kode'] }}</b></td><td>{{ $x['nama'] }}</td><td style="width:150pt">@if ($x['level'])<div class="jalur"><div style="width:{{ $x['persen'] }}%;background:{{ MaturityLevel::from($x['level'])->warna() }}"></div><div class="target"></div></div>@endif</td><td class="kanan" style="width:42pt"><b>{{ $x['persen'] === null ? ($x['kosong'] ? 'Kosong' : 'N/A') : angka($x['persen']) }}</b></td><td style="width:66pt">{!! $kategori($x['level']) !!}</td></tr>@endforeach
</tbody></table>

@if ($banding['metode'])
<h2>Kuesioner dibanding cara lain</h2>
<table><thead><tr><th>Cara lain</th><th class="kanan">Item sama</th><th class="kanan">Kuesioner</th><th class="kanan">Cara lain</th><th class="kanan">Berbeda 1,0 atau lebih</th></tr></thead><tbody>
@foreach ($banding['metode'] as $b)<tr><td>{{ $b['metode'] }}</td><td class="kanan">{{ $b['item'] }}</td><td class="kanan">{{ angka($b['kuesioner']) }}</td><td class="kanan">{{ angka($b['lain']) }}</td><td class="kanan">{{ $b['jauh'] }}</td></tr>@endforeach
</tbody></table>
@endif

<h2>Program perbaikan</h2>
@if ($program->isEmpty())<p>{{ $p->status === App\Enums\StatusPeriode::Terbit ? 'Tidak ada parameter di bawah '.angka(Program::TARGET, 0).'%.' : 'Disusun saat hasil dipublikasikan.' }}</p>
@else
<table><thead><tr><th>Parameter</th><th>Tindakan</th><th style="width:100pt">Penanggung jawab dan tenggat</th></tr></thead><tbody>
@foreach ($program as $x)<tr><td style="width:120pt"><b>{{ $x->parameter->code }}</b> {{ $x->parameter->name }}<br><span class="redup">{{ angka($x->persen) }}%, dampak +{{ angka($x->dampak) }} poin</span></td><td class="baris">{{ $x->tindakan }}</td><td>{{ $x->penanggung_jawab ?? 'Belum ditunjuk' }}<br>{{ $x->tenggat?->translatedFormat('j M Y') ?? 'Tenggat belum diisi' }}<br>{{ $x->sebutanStatus() }}</td></tr>@endforeach
</tbody></table>
@endif

<h2>Tim penilai</h2>
<table><tbody>@foreach ($p->tim as $t)<tr><td><b>{{ $t->nama }}</b></td><td>{{ $t->peran->getLabel() }}</td><td>{{ $t->no_registrasi }}</td></tr>@endforeach</tbody></table>
<p class="redup" style="margin-top:10pt">Dibuat dengan {{ $nama }} pada {{ now()->translatedFormat('j F Y') }}.</p>
</body></html>
