@use('App\Enums\Metode')
@use('App\Skor\MaturityLevel')
<x-filament-panels::page>
    @php($h = $this->hasil())
    @php($p = $this->pilihan())
    <p class="b-standar">Semua skor di sini karangan dan selalu sama. Pilih satu parameter, lalu cocokkan dengan hitungan Anda sendiri.</p>

    <div class="b-saring">
        <label>Parameter
            <select wire:model.live="parameter">
                @foreach ($h['indikator'] as $i)
                    <optgroup label="{{ $i['kode'] }} {{ Str::limit($i['nama'], 60) }}">
                        @foreach ($i['parameter'] as $x)<option value="{{ $x['kode'] }}">{{ $x['kode'] }} {{ $x['nama'] }}</option>@endforeach
                    </optgroup>
                @endforeach
            </select>
        </label>
    </div>

    <section class="b-kotak">
        <header><h3>Langkah 1 dan 2: rata-rata tiap metode, lalu capaian item</h3></header>
        @foreach ($p['item'] as $i)
            @php($ada = array_filter($i['metode'], fn ($m) => $m['rata'] !== null))
            <div class="b-butir">
                <h4>{{ $i['kode'] }} {{ $i['nama'] }}</h4>
                <ul>
                    @foreach ($i['metode'] as $m => $x)
                        <li>{{ Metode::from($m)->getLabel() }}: {{ $x['rata'] === null ? ($x['na'] ? 'N/A, tidak dihitung' : 'belum diisi, tidak dihitung') : angka($x['rata']).' dari '.$x['n'].' skor' }}</li>
                    @endforeach
                </ul>
                @if ($ada)
                    <p class="b-kecil">({{ implode(' + ', array_map(fn ($x) => angka($x['rata']), $ada)) }}) / (5 x {{ count($ada) }}) = <b>{{ angka($i['persen']) }}%</b></p>
                @endif
            </div>
        @endforeach
    </section>

    <section class="b-kotak">
        <header><h3>Langkah 3: capaian parameter {{ $p['kode'] }}</h3></header>
        <div class="b-butir">
            @php($ada = array_filter(array_column($p['item'], 'persen'), fn ($x) => $x !== null))
            @if ($p['capaian'] === null)
                <p>Semua item N/A atau kosong, jadi bobot {{ angka($p['bobot'] * 100, 1) }}% dikeluarkan dari hitungan.</p>
            @else
                <p>Rata-rata dari {{ count($ada) }} item = <b>{{ angka($p['persen']) }}%</b>, kategori {{ MaturityLevel::from($p['level'])->name }}.</p>
                <p>Dikali bobot {{ angka($p['bobot'], 2) }} = <b>{{ angka($p['nilai'], 6) }}</b></p>
            @endif
        </div>
    </section>

    <section class="b-kotak">
        <header><h3>Langkah 4: skor seluruhnya</h3></header>
        <div class="b-butir">
            <p>Jumlah nilai semua parameter {{ angka($h['nilai'], 6) }} / jumlah bobot yang punya skor {{ angka($h['bobot_aktif'], 2) }} = <b>{{ angka($h['persen']) }}%</b>, kategori {{ MaturityLevel::from($h['level'])->name }}.</p>
            <p class="b-kecil">{{ $h['butir']['terisi'] }} dari {{ $h['butir']['total'] }} butir terisi, {{ $h['butir']['na'] }} di antaranya N/A. {{ $h['sementara'] ? 'Skor ini sementara, karena belum semua butir terisi.' : '' }}</p>
        </div>
        <div class="b-gulir b-butir">
            <table class="b-tabel">
                <thead><tr><th>Parameter</th><th>Capaian</th><th>Bobot</th><th>Nilai</th></tr></thead>
                <tbody>
                    @foreach ($h['indikator'] as $i)
                        @foreach ($i['parameter'] as $x)
                            <tr><td>{{ $x['kode'] }} {{ $x['nama'] }}</td><td>{{ $x['persen'] === null ? 'N/A' : angka($x['persen']).'%' }}</td><td>{{ angka($x['bobot'], 2) }}</td><td>{{ angka($x['nilai'], 6) }}</td></tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-filament-panels::page>
