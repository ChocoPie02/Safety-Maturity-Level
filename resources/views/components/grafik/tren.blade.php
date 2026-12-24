@props(['titik', 'maks' => 100, 'min' => 0, 'desimal' => 1, 'satuan' => ''])
{{-- titik: daftar {label, nilai}, dari yang paling lama. Angkanya selalu tertulis, jadi tidak bergantung pada kursor. --}}
@php
    $n = count($titik);
    $l = max(320, min(1000, $n * 110));
    $x = fn (int $i): float => $n === 1 ? $l / 2 : round(44 + $i * ($l - 88) / ($n - 1), 1);
    $y = fn (float $v): float => round(168 - ($v - $min) / max(.0001, $maks - $min) * 130, 1);
    $ada = array_filter($titik, fn (array $t) => $t['nilai'] !== null);
    // Terlalu banyak titik: labelnya ditulis selang-seling supaya tidak bertumpuk.
    $tiap = (int) max(1, ceil($n / 9));
@endphp
<div class="gulir"><svg viewBox="0 0 {{ $l }} 200" class="tren" style="max-width:{{ $l }}px" role="img" aria-label="Tren: {{ implode(', ', array_map(fn ($t) => $t['label'].' '.angka($t['nilai'], $desimal).$satuan, $ada)) }}">
    @foreach ([0, .5, 1] as $g)<line x1="20" x2="{{ $l - 20 }}" y1="{{ 168 - $g * 130 }}" y2="{{ 168 - $g * 130 }}" class="cincin"/>@endforeach
    @if (count($ada) > 1)<polyline points="{{ implode(' ', array_map(fn (int $i, array $t) => $x($i).','.$y($t['nilai']), array_keys($ada), $ada)) }}" class="garis"/>@endif
    @foreach ($titik as $i => $t)
        @if ($t['nilai'] !== null)
            <circle cx="{{ $x($i) }}" cy="{{ $y($t['nilai']) }}" r="5" class="titik"><title>{{ $t['label'] }}: {{ angka($t['nilai'], $desimal) }}{{ $satuan }}</title></circle>
            @if (($n - 1 - $i) % $tiap === 0)<text x="{{ $x($i) }}" y="{{ $y($t['nilai']) - 12 }}" text-anchor="middle" class="angka-titik">{{ angka($t['nilai'], $desimal) }}{{ $satuan }}</text>@endif
        @endif
        @if (($n - 1 - $i) % $tiap === 0)<text x="{{ $x($i) }}" y="192" text-anchor="middle">{{ Str::limit($t['label'], 14, '.') }}</text>@endif
    @endforeach
</svg></div>
