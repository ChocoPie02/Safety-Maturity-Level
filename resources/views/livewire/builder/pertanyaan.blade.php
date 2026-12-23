<div>
    @foreach ($bagian as $b)
        <section class="b-kotak" wire:key="b{{ $b->id }}" aria-label="{{ $b->name }}">
            <header>
                <div><h3>{{ $b->name }}</h3>
                    @if ($kelompok && ($b->options['kelompok'] ?? []))
                        <p>Hanya untuk {{ implode(', ', array_intersect_key($kelompok, array_flip($b->options['kelompok']))) }}</p>
                    @endif
                </div>
                <div class="b-alat">
                    <button type="button" wire:click="geserBagian({{ $b->id }}, -1)" @disabled($loop->first)>Naik</button>
                    <button type="button" wire:click="geserBagian({{ $b->id }}, 1)" @disabled($loop->last)>Turun</button>
                    {{ ($this->ubahKelompokAction)(['bagian' => $b->id]) }}
                    @if ($bagian->count() > 1)
                        {{ ($this->hapusKelompokAction)(['bagian' => $b->id]) }}
                    @endif
                </div>
            </header>
            <ol class="b-soal" x-sortable x-on:end.stop="$wire.urutkan({{ $b->id }}, $event.target.sortable.toArray())">
                @foreach ($b->fields as $p)
                    @php($n = $p->field_responses_count)
                    <li wire:key="p{{ $p->id }}" x-sortable-item="{{ $p->id }}" @class(['mati' => ! $p->opsi('is_active', true)])>
                        <span class="b-pegang" x-sortable-handle title="Geser untuk mengubah urutan" aria-hidden="true">⠿</span>
                        <div>
                            <strong>{{ $p->name }}</strong>
                            <span>{{ $p->jenis()->getLabel() }}{{ $p->opsi('pilihan') ? ': '.implode(', ', $p->pilihan()) : '' }}. {{ $p->opsi('is_required', true) ? 'Wajib' : 'Boleh kosong' }}. {{ $n }} jawaban.</span>
                            @if ($p->opsi('syarat'))<span>Tampil menurut jawaban sebelumnya.</span>@endif
                            @if ($kelompok && $p->opsi('kelompok'))<span>Hanya untuk {{ implode(', ', array_intersect_key($kelompok, array_flip($p->opsi('kelompok')))) }}.</span>@endif
                            @unless ($p->opsi('is_active', true))<span><b>Disembunyikan dari responden.</b></span>@endunless
                        </div>
                        <div class="b-alat">
                            <button type="button" wire:click="geserPertanyaan({{ $p->id }}, -1)" @disabled($loop->first)>Naik</button>
                            <button type="button" wire:click="geserPertanyaan({{ $p->id }}, 1)" @disabled($loop->last)>Turun</button>
                            {{ ($this->ubahPertanyaanAction)(['pertanyaan' => $p->id]) }}
                            <button type="button" wire:click="sembunyikan({{ $p->id }})">{{ $p->opsi('is_active', true) ? 'Sembunyikan' : 'Tampilkan lagi' }}</button>
                            @if ($p->perubahan_count) {{ ($this->riwayatAction)(['pertanyaan' => $p->id]) }} @endif
                            @unless ($n) {{ ($this->hapusPertanyaanAction)(['pertanyaan' => $p->id]) }} @endunless
                        </div>
                    </li>
                @endforeach
            </ol>
            @if ($b->fields->isEmpty())<p class="b-kosong">Belum ada pertanyaan di bagian ini.</p>@endif
            <footer>{{ ($this->tambahPertanyaanAction)(['bagian' => $b->id]) }}</footer>
        </section>
    @endforeach
    {{ $this->tambahKelompokAction }}
    <p class="b-kecil">Pertanyaan yang sudah punya jawaban tidak bisa dihapus, hanya disembunyikan. Jawabannya tetap ada.</p>
    <x-filament-actions::modals />
</div>
