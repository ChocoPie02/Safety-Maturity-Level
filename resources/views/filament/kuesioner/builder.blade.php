<x-filament-panels::page>
    @php($kini = $this->kini())
    <nav class="b-nav" aria-label="Bagian Builder">
        @foreach ($this->terpasang() as $kunci => $b)
            <button type="button" wire:click="pilih('{{ $kunci }}')" @if ($kunci === $kini->kunci()) aria-current="page" @endif>
                <b>{{ $b->judul() }}</b><span>{{ $b->ringkasan($this->kuesioner()) }}</span>
            </button>
        @endforeach
        @if ($this->tambahBagianAction->isVisible()) {{ $this->tambahBagianAction }} @endif
    </nav>
    <div class="b-judul">
        <div><h2>{{ $kini->judul() }}</h2><p>{{ $kini->keterangan() }}</p></div>
        @if ($this->lepasBagianAction->isVisible()) {{ $this->lepasBagianAction }} @endif
    </div>
    @livewire($kini->layar(), ['kuesioner' => $this->kuesioner()], key($kini->kunci()))
</x-filament-panels::page>
