<x-filament-panels::page>
    @php($kelompok = $this->kelompok())
    <div class="b-saring">
        <label>Site
            <select wire:model.live="site">@foreach ($this->daftarSite() as $id => $nama)<option value="{{ $id }}" @selected($id === $this->siteKini())>{{ $nama }}</option>@endforeach</select>
        </label>
    </div>
    <p @class(['b-kabar', 'ok' => App\Penilaian\Pemenuhan::semuaTerpenuhi($kelompok)])>{{ App\Penilaian\Pemenuhan::semuaTerpenuhi($kelompok) ? 'Target terpenuhi di semua jabatan.' : 'Target belum terpenuhi.' }} Target mengikuti jumlah karyawan aktif saat ini.</p>
    @if ($n = $this->belumBerpasangan())
        <p class="b-kabar">{{ $n }} karyawan di site ini belum masuk hitungan, karena jabatannya belum dipasangkan di Builder, bagian Jabatan.</p>
    @endif
    @foreach ($kelompok as $g)
        <section class="b-kotak">
            <header><h3>{{ $g['nama'] }}</h3><span>{{ $g['karyawan'] }} karyawan, {{ $g['target'] === null ? 'tanpa target' : "target {$g['target']}" }}, {{ $g['masuk'] }} sudah mengisi</span></header>
            <table class="b-tabel b-lapis">
                <thead><tr><th>Jabatan</th><th>Karyawan</th><th>Target</th><th>Sudah mengisi</th></tr></thead>
                <tbody>
                    @forelse ($g['jabatan'] as $j)
                        <tr><td>{{ $j['nama'] }}</td><td>{{ $j['karyawan'] }}</td><td>{{ $j['target'] ?? '-' }}</td><td>{{ $j['masuk'] }}@if ($j['target'] !== null) <span class="b-kecil">{{ $j['masuk'] >= $j['target'] ? 'terpenuhi' : 'kurang '.($j['target'] - $j['masuk']) }}</span>@endif</td></tr>
                    @empty
                        <tr><td colspan="4">Belum ada jabatan di kelompok ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    @endforeach
</x-filament-panels::page>
