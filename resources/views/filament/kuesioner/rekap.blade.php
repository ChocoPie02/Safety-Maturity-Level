@php
    $rekap = $this->rekap();
    $jumlah = $rekap->jumlah();
    $minimal = App\Services\EksporJawaban::MINIMAL;
    $nama = ['periode' => ['Periode', 'Semua periode'], 'site' => ['Site', 'Semua site'], 'kelompok' => ['Kelompok', 'Semua kelompok'], 'bulan' => ['Bulan', 'Semua bulan']];
@endphp
<x-filament-panels::page>
    <div class="b-saring">
        @foreach ($rekap->saringan() as $kunci => $pilihan)
            @if (count($pilihan) > 1 || $this->{$kunci} !== '')
                <label>{{ $nama[$kunci][0] }}
                    <select wire:model.live="{{ $kunci }}">
                        <option value="">{{ $nama[$kunci][1] }}</option>
                        @foreach ($pilihan as $nilai => $label)<option value="{{ $nilai }}">{{ $label }}</option>@endforeach
                    </select>
                </label>
            @endif
        @endforeach
    </div>

    @if ($rekap->ditahan())
        <p class="b-kosong">Jawaban untuk saringan ini kurang dari {{ $minimal }}, jadi hasilnya belum ditampilkan supaya pengisinya tidak bisa ditebak.</p>
    @elseif (! $jumlah)
        <p class="b-kosong">Belum ada jawaban yang bisa direkap.@if ($this->kuesioner()->punyaIdentitas()) Kuesioner ini memakai ID dan nama, jadi hasil satu site baru tampil setelah ada {{ $minimal }} jawaban.@endif</p>
    @else
        <p class="b-kecil">Dihitung dari {{ $jumlah }} jawaban. Rincian per kelompok atau site hanya tampil jika ada paling sedikit {{ $minimal }} jawaban.</p>
        @php($soal = $rekap->soal())
        <div>
            @foreach ($this->kuesioner()->sections as $bagian)
                @continue($bagian->fields->isEmpty())
                <section class="b-kotak" wire:key="bagian-{{ $bagian->id }}">
                    <header><h3>{{ $bagian->name }}</h3></header>
                    @foreach ($bagian->fields as $p)
                        @php($s = $soal[$p->id])
                        <div class="b-rekap" wire:key="soal-{{ $p->id }}">
                            <h4>{{ $p->name }}</h4>
                            <p class="b-kecil">{{ $p->jenis()->getLabel() }}, {{ $s['n'] }} jawaban{{ $p->opsi('is_active', true) ? '' : ', disembunyikan dari responden' }}</p>
                            @if ($s['angka'])
                                <p class="b-angka">@foreach ($s['angka'] as $label => $nilai)<span>{{ $label }} <b>{{ $nilai }}</b></span>@endforeach</p>
                            @endif
                            @if ($s['batang'] && $s['n'])
                                <ul class="b-batang">
                                    @foreach ($s['batang'] as $b)
                                        <li><span>{{ $b['label'] }}</span><span><i @class(['nol' => ! $b['n']]) style="width: {{ round($b['persen'], 1) }}%"></i></span><span>{{ $b['n'] }} ({{ round($b['persen']) }}%)</span></li>
                                    @endforeach
                                </ul>
                            @endif
                            @foreach ($s['banding'] as $menurut => $baris)
                                <details class="b-banding"><summary>Rata-rata menurut {{ mb_strtolower($menurut) }}</summary>
                                    <table class="b-tabel"><thead><tr><th>{{ $menurut }}</th><th>Rata-rata</th><th>Jawaban</th></tr></thead>
                                        <tbody>@foreach ($baris as $b)<tr><td>{{ $b['nama'] }}</td><td>{{ App\Kuesioner\Rekap::tulis($b['rata']) }}</td><td>{{ $b['n'] }}</td></tr>@endforeach</tbody></table>
                                </details>
                            @endforeach
                            @if ($s['tulisan'])
                                <ul class="b-tulisan" tabindex="0" aria-label="Jawaban tertulis">@foreach ($s['tulisan'] as $t)<li>{{ $t }}</li>@endforeach</ul>
                                @if ($s['n'] > count($s['tulisan']))<p class="b-kecil">{{ count($s['tulisan']) }} jawaban terbaru. Selebihnya ada di tab Jawaban.</p>@endif
                            @endif
                        </div>
                    @endforeach
                </section>
            @endforeach
        </div>
    @endif
</x-filament-panels::page>
