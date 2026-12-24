@use('App\Enums\CaraSampel')
<x-filament-panels::page>
    @php($kelompok = $this->kelompok())
    @php($draf = $this->periode()->status === App\Enums\StatusPeriode::Draf)
    @unless ($draf)
        <p @class(['b-kabar', 'ok' => App\Penilaian\Pemenuhan::semuaTerpenuhi($kelompok)])>
            {{ App\Penilaian\Pemenuhan::semuaTerpenuhi($kelompok) ? 'Target terpenuhi di semua jabatan.' : 'Target belum terpenuhi. Jawaban di atas target tetap diterima selama periode dibuka.' }}
        </p>
    @endunless
    @if ($n = $this->belumBerpasangan())
        <p class="b-kabar">{{ $n }} karyawan di site ini belum masuk hitungan, karena jabatannya belum dipasangkan di Builder kuesioner, bagian Jabatan.</p>
    @endif
    @if ($draf && array_sum(array_column($kelompok, 'karyawan')) === 0)
        <p class="b-kabar">Belum ada karyawan yang terhitung. Isi bagian Jabatan di Builder kuesioner, lalu tekan Hitung dari daftar karyawan.</p>
    @endif

    <form wire:submit="simpan">
        @foreach ($kelompok as $g)
            <section class="b-kotak" wire:key="k-{{ $g['kunci'] }}">
                <header>
                    <h3>{{ $g['nama'] }}</h3>
                    <span>{{ $g['karyawan'] }} karyawan, {{ $g['target'] === null ? 'tanpa target' : "target {$g['target']}" }}{{ $draf ? '' : ", {$g['masuk']} sudah mengisi" }}</span>
                </header>
                @if ($ubah)
                    <div class="b-saring b-butir">
                        <label>Cara menghitung
                            <select wire:model.live="isian.{{ $g['kunci'] }}.cara">@foreach (CaraSampel::cases() as $c)<option value="{{ $c->value }}">{{ $c->getLabel() }}</option>@endforeach</select>
                        </label>
                        @if ($i = $g['cara']->isian())
                            <label>{{ $i[0] }} ({{ $i[1] }})<input inputmode="decimal" maxlength="8" wire:model.live.debounce.400ms="isian.{{ $g['kunci'] }}.nilai"></label>
                        @endif
                    </div>
                @endif
                <table class="b-tabel b-lapis">
                    <thead><tr><th>Jabatan</th><th>Karyawan</th><th>Target</th>@unless ($draf)<th>Sudah mengisi</th>@endunless</tr></thead>
                    <tbody>
                        @forelse ($g['jabatan'] as $j)
                            <tr wire:key="j-{{ $j['kunci'] }}">
                                <td>{{ $j['nama'] }}</td>
                                <td>@if ($ubah)<input class="b-angka-isi" inputmode="numeric" maxlength="6" aria-label="Karyawan {{ $j['nama'] }}" wire:model.live.debounce.400ms="isian.{{ $g['kunci'] }}.karyawan.{{ $j['kunci'] }}">@else{{ $j['karyawan'] }}@endif</td>
                                <td>{{ $j['target'] ?? '-' }}</td>
                                @unless ($draf)<td>{{ $j['masuk'] }}@if ($j['target'] !== null) <span class="b-kecil">{{ $j['karyawan'] === 0 ? 'tidak ada karyawan' : ($j['masuk'] >= $j['target'] ? 'terpenuhi' : 'kurang '.($j['target'] - $j['masuk'])) }}</span>@endif</td>@endunless
                            </tr>
                        @empty
                            <tr><td colspan="4">Belum ada jabatan di kelompok ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        @endforeach
        @if ($ubah)
            @unless ($draf)
                <label class="b-alasan">Alasan perubahan<textarea rows="2" maxlength="1000" wire:model="alasan"></textarea></label>
            @endunless
            <div class="b-pilihan">
                <x-filament::button type="submit">Simpan target</x-filament::button>
                @unless ($draf)<x-filament::button color="gray" wire:click="batal">Batal</x-filament::button>@endunless
            </div>
        @elseif ($this->periode()->terbuka())
            <x-filament::button color="gray" wire:click="mulaiUbah">Ubah target</x-filament::button>
        @endif
    </form>
</x-filament-panels::page>
