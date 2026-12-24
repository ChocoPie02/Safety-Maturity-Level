@php($item = $this->item())
<div class="b-standar">
    <p class="b-kecil">{{ $item->parameter->indicator->judul() }}<br>{{ $item->parameter->judul() }}, bobot {{ rtrim(rtrim(number_format($item->parameter->weight * 100, 2, ',', '.'), '0'), ',') }}%</p>
    @unless ($item->is_active)<p class="b-tinjau">Item ini nonaktif.</p>@endunless
    @if ($item->perlu_ditinjau)
        <div class="b-tinjau"><p><strong>Perlu ditinjau.</strong> {{ $item->perlu_ditinjau }}</p>
            @if ($this->sudahDitinjauAction->isVisible()){{ $this->sudahDitinjauAction }}@endif</div>
    @endif

    <section class="b-kotak"><header><h3>Rubrik</h3></header>
        <dl class="b-rubrik">
            @foreach ($item->rubrik() as $n => $isi)
                <div><dt><b>{{ $n }}</b> {{ App\Skor\MaturityLevel::from($n)->name }}</dt><dd>{{ $isi }}</dd></div>
            @endforeach
        </dl>
    </section>

    <section class="b-kotak"><header><h3>Dinilai lewat</h3></header>
        @foreach ($item->methods as $b)
            <div class="b-butir" wire:key="butir-{{ $b->id }}">
                <h4>{{ $b->judul() }}</h4>
                @if ($b->pertanyaan)<p class="b-baris">{{ $b->pertanyaan }}</p>@endif
                @if ($b->metode === App\Enums\Metode::Dokumen && $item->dokumen)<p class="b-baris">{{ $item->dokumen }}</p>@endif
                @if ($b->perlu_ditinjau)
                    <div class="b-tinjau"><p><strong>Perlu ditinjau.</strong> {{ $b->perlu_ditinjau }}</p>
                        @if ($b->usulan)<p><strong>Usulan pengganti:</strong></p><p class="b-baris">{{ $b->usulan }}</p>@endif
                        @if ($this->pakaiUsulanAction->isVisible())
                            <div class="b-pilihan">{{ ($this->pakaiUsulanAction)(['butir' => $b->id]) }} {{ ($this->biarkanAction)(['butir' => $b->id]) }}</div>
                        @endif
                    </div>
                @endif
            </div>
        @endforeach
    </section>

    @php($riwayat = $this->riwayat())
    @if ($riwayat->isNotEmpty())
        <section class="b-kotak"><header><h3>Riwayat perubahan</h3></header>
            @foreach ($riwayat as $r)
                <div class="b-butir b-riwayat">
                    <p class="b-kecil">{{ $r->created_at->translatedFormat('j F Y, H.i') }}, {{ $r->oleh() }}: {{ $r->judul }}, {{ $r->namaKolom() }}{{ $r->catatan ? ". {$r->catatan}." : '' }}</p>
                    <p><del>{{ $r->lama ?? '(kosong)' }}</del></p><p>{{ $r->baru ?? '(kosong)' }}</p>
                </div>
            @endforeach
        </section>
    @endif
</div>
