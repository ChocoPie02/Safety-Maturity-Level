<div>
    <section class="b-kotak" aria-label="Susunan dashboard">
        <header>
            <div><h3>{{ $draf['judul'] }}</h3>
                <p class="b-kecil">{{ ! $terbit ? 'Draf. Belum bisa dibuka pembaca dashboard.' : ($draf == $terbit ? 'Sudah dipublikasikan.' : 'Ada perubahan yang belum dipublikasikan.') }}</p></div>
            <div class="b-alat">
                {{ $this->judulAction }}
                @if ($terbit)<a class="b-tautan" href="{{ route('dashboard', $kuesioner) }}" target="_blank" rel="noopener">Buka dashboard</a>@endif
            </div>
        </header>
        @if ($draf['blok'])
            <ol class="b-soal" x-sortable x-on:end.stop="$wire.urutkan($event.target.sortable.toArray())">
                @foreach ($draf['blok'] as $b)
                    <li wire:key="blok-{{ $b['kunci'] }}" x-sortable-item="{{ $b['kunci'] }}">
                        <span class="b-pegang" x-sortable-handle title="Geser untuk mengubah urutan" aria-hidden="true">⠿</span>
                        <div><strong>{{ $b['judul'] }}</strong><span>{{ App\Enums\JenisBlok::tryFrom($b['jenis'])?->getLabel() }}</span>
                            @isset($masalah[$b['kunci']])<span class="b-salah">Perlu diperbaiki: {{ $masalah[$b['kunci']] }}</span>@endisset</div>
                        <div class="b-alat">
                            <select aria-label="Lebar {{ $b['judul'] }}" wire:change="lebar('{{ $b['kunci'] }}', $event.target.value)">@foreach (App\Dashboard\Papan::LEBAR as $l => $nama)<option value="{{ $l }}" @selected($l === $b['lebar'])>{{ $nama }}</option>@endforeach</select>
                            <button type="button" wire:click="geser('{{ $b['kunci'] }}', -1)" @disabled($loop->first)>Naik</button>
                            <button type="button" wire:click="geser('{{ $b['kunci'] }}', 1)" @disabled($loop->last)>Turun</button>
                            {{ ($this->ubahBlokAction)(['blok' => $b['kunci']]) }}
                            {{ ($this->hapusBlokAction)(['blok' => $b['kunci']]) }}
                        </div>
                    </li>
                @endforeach
            </ol>
        @else
            <div class="b-kosong"><p>Belum ada blok. Mulai dari susunan awal yang dibuat dari pertanyaan kuesioner ini, atau tambahkan satu per satu.</p>
                <p style="margin-top: 12px"><x-filament::button wire:click="awal">Pakai susunan awal</x-filament::button></p></div>
        @endif
        <footer class="b-alat">{{ $this->tambahBlokAction }}
            @foreach ([$this->terbitkanAction, $this->buangAction, $this->salinDashboardAction] as $aksi)@if ($aksi->isVisible()) {{ $aksi }} @endif @endforeach
        </footer>
    </section>
    @if ($draf['blok'])
        <h3 class="b-anak">Pratinjau draf</h3>
        <iframe class="b-papan" src="{{ $alamat }}" title="Pratinjau dashboard" wire:key="{{ $alamat }}" loading="lazy"></iframe>
    @endif
    <x-filament-actions::modals />
</div>
