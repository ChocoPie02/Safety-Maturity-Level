<x-filament-panels::page>
    @php($p = $this->periode()->loadMissing(['indikator', 'tim', 'kuesioner', 'dasar', 'links.site', 'links.kuesioner.module']))
    @if ($p->status === App\Enums\StatusPeriode::Draf)
        <section class="b-kotak">
            <header><h3>Syarat sebelum dibuka</h3></header>
            <ul class="b-syarat">
                @foreach ($this->syarat() as $s)
                    <li @class(['ok' => $s['terpenuhi']])><x-filament::icon :icon="$s['terpenuhi'] ? 'heroicon-m-check-circle' : 'heroicon-o-minus-circle'" />{{ $s['syarat'] }}@unless ($s['terpenuhi'])<b>Belum</b>@endunless</li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="b-kotak">
        <header><h3>Cakupan</h3></header>
        <dl class="b-data">
            <div><dt>Jenis</dt><dd>{{ $p->jenis->getLabel() }}</dd></div>
            <div><dt>Indikator</dt><dd>@foreach ($p->indikator as $i)<p>{{ $i->judul() }}</p>@endforeach</dd></div>
            @if ($p->dasar)<div><dt>Indikator lain</dt><dd>Memakai hasil {{ $p->dasar->nama }}, {{ $p->dasar->selesai->translatedFormat('j F Y') }}</dd></div>@endif
            <div><dt>Kuesioner</dt><dd>{{ $p->kuesioner->name }}
                @foreach ($p->links as $l)<p class="b-kecil">{{ $l->tempat() }}: {{ $l->terpakai }} jawaban, {{ Str::lower($l->keadaan()->getLabel()) }}</p>@endforeach
                @can('view', $p->kuesioner)<p><a class="fi-link" href="{{ App\Filament\Resources\KuesionerResource::getUrl('link', ['record' => $p->kuesioner]) }}">Buka link dan QR</a></p>@endcan
            </dd></div>
        </dl>
    </section>

    <section class="b-kotak">
        <header><h3>Tim penilai</h3><div class="b-alat">{{ $this->ubahTimAction }}</div></header>
        @forelse ($p->tim as $t)
            <div class="b-butir"><h4>{{ $t->nama }}</h4><p class="b-kecil">{{ $t->peran->getLabel() }}{{ $t->no_registrasi ? ", registrasi {$t->no_registrasi}" : '' }}</p></div>
        @empty
            <p class="b-kosong">Belum ada anggota tim.</p>
        @endforelse
    </section>

    @if ($p->status !== App\Enums\StatusPeriode::Draf)
        <section class="b-kotak">
            <header><h3>Kemajuan penilaian</h3><div class="b-alat"><a class="fi-link" href="{{ route('kerja.periode', $p) }}">Buka tempat kerja assessor</a></div></header>
            <dl class="b-data">
                @foreach ($this->kemajuan() as $nama => $k)<div><dt>{{ $nama }}</dt><dd>{{ $k['terisi'] }} dari {{ $k['total'] }} item</dd></div>@endforeach
            </dl>
        </section>
        <section class="b-kotak">
            <header><h3>Latihan menyamakan persepsi</h3><div class="b-alat">{{ $this->buatLatihanAction }}</div></header>
            @forelse ($p->latihan()->with(['a', 'b', 'isian'])->get() as $l)
                <div class="b-butir"><h4><a class="fi-link" href="{{ route('kerja.latihan', $l) }}">{{ $l->nama }}</a></h4><p class="b-kecil">{{ $l->a->name }} dan {{ $l->b->name }}, {{ count($l->butir) }} butir. {{ $l->selesai() ? 'Selesai.' : 'Belum selesai.' }}</p></div>
            @empty
                <p class="b-kosong">Belum ada latihan.</p>
            @endforelse
        </section>
    @endif

    <section class="b-kotak">
        <header><h3>Riwayat</h3></header>
        @foreach ($p->catatan()->with('user')->limit(50)->get() as $c)
            <div class="b-butir">
                <h4>{{ $c->kejadian }}</h4>
                <p class="b-kecil">{{ $c->user?->name ?? 'Sistem' }}, {{ $c->created_at->translatedFormat('j M Y, H.i') }}</p>
                @if ($c->rincian)<p class="b-baris">{{ $c->rincian }}</p>@endif
                @if ($c->alasan)<p class="b-baris">Alasan: {{ $c->alasan }}</p>@endif
            </div>
        @endforeach
    </section>
</x-filament-panels::page>
