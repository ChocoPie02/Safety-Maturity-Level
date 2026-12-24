@props(['titik', 'target' => 70])
{{-- titik: daftar {label, persen}. Label pendek saja, namanya ada di tabel di sebelahnya. --}}
@php
    $n = max(3, count($titik));
    $letak = function (int $i, float $p) use ($n): array {
        $a = $i * 2 * M_PI / $n - M_PI / 2;

        return [round(130 + cos($a) * .92 * $p, 1), round(130 + sin($a) * .92 * $p, 1)];
    };
    $bidang = fn (callable $f): string => implode(' ', array_map(fn (int $i) => implode(',', $letak($i, $f($i))), range(0, $n - 1)));
@endphp
<svg viewBox="0 0 260 260" class="radar" role="img" aria-label="Grafik radar: {{ implode(', ', array_map(fn ($t) => $t['label'].' '.($t['persen'] === null ? 'tidak dinilai' : angka($t['persen'], 1).' persen'), $titik)) }}">
    @foreach ([25, 50, 75, 100] as $p)<polygon points="{{ $bidang(fn () => $p) }}" class="cincin"/>@endforeach
    @if ($target !== null)<polygon points="{{ $bidang(fn () => $target) }}" class="cincin target"/>@endif
    @foreach (range(0, $n - 1) as $i)<line x1="130" y1="130" x2="{{ $letak($i, 100)[0] }}" y2="{{ $letak($i, 100)[1] }}" class="cincin"/>@endforeach
    <polygon points="{{ $bidang(fn (int $i) => (float) ($titik[$i]['persen'] ?? 0)) }}" class="bidang"/>
    @foreach ($titik as $i => $t)
        @if ($t['persen'] !== null)<circle cx="{{ $letak($i, $t['persen'])[0] }}" cy="{{ $letak($i, $t['persen'])[1] }}" r="4.5" class="titik"/>@endif
        <text x="{{ $letak($i, 117)[0] }}" y="{{ $letak($i, 117)[1] + 5 }}" text-anchor="middle">{{ $t['label'] }}</text>
    @endforeach
</svg>
