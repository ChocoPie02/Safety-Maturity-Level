@props(['persen', 'lebar' => 1000, 'tinggi' => 300])
{{-- Penampang jenjang tambang. Sumbu mendatar adalah skor 0 sampai 100, jadi lebar jenjang sama dengan rentang kategorinya. --}}
@php
    $dari = [0, 50, 70, 80, 90, 100];
    $sempit = $lebar < 640;
    $x = fn (float $p): float => round($p / 100 * $lebar, 1);
    $dasar = $tinggi - 34;
    $naik = $sempit ? 26 : 36;
    $y = fn (int $i): float => $dasar - 26 - $i * $naik;
    $kini = App\Skor\MaturityLevel::dari($persen);
    $i = $kini->value - 1;
    $xs = $x($persen);
    $d = "M0 $dasar";
    foreach ($dari as $n => $a) {
        if ($n < 5) {
            $d .= 'L'.$x($a).' '.($n ? $y($n - 1) : $y(0)).'L'.($x($a) + ($n ? min(9, $lebar / 70) : 0)).' '.$y($n).'L'.$x($dari[$n + 1]).' '.$y($n);
        }
    }
    $d .= "L$lebar {$dasar}Z";
    [$bl, $bt, $tiang] = $sempit ? [78, 28, 58] : [104, 36, 84];
    // Skor rendah: benderanya berkibar ke kanan supaya tidak keluar bidang.
    $arah = $xs < $bl + 6 ? 1 : -1;
    $id = 'capai-'.$lebar;
@endphp
<svg {{ $attributes->merge(['class' => 'profil']) }} viewBox="0 0 {{ $lebar }} {{ $tinggi }}" role="img" aria-label="Skor {{ angka($persen) }} persen berada di kategori {{ $kini->name }}">
    <defs><clipPath id="{{ $id }}"><rect width="{{ $xs }}" height="{{ $tinggi }}"/></clipPath></defs>
    <path d="{{ $d }}" class="batu"/><path d="{{ $d }}" class="batu capai" clip-path="url(#{{ $id }})"/>
    @foreach (App\Skor\MaturityLevel::cases() as $n => $l)
        @php($tengah = ($x($dari[$n]) + $x($dari[$n + 1])) / 2)
        @if ($sempit && $n > 1)<text transform="translate({{ $tengah + 4 }} {{ $dasar - 8 }}) rotate(-90)">{{ $l->name }}</text>
        @else<text x="{{ $n ? $tengah : 14 }}" y="{{ $dasar - 10 }}" text-anchor="{{ $n ? 'middle' : 'start' }}">{{ $l->name }}</text>@endif
        <rect x="{{ $x($dari[$n]) + ($n ? 9 : 0) }}" y="{{ $y($n) - 4 }}" width="{{ $x($dari[$n + 1]) - $x($dari[$n]) - ($n ? 9 : 0) }}" height="4" fill="{{ $l->warna() }}"/>
        @if ($n)<text x="{{ $x($dari[$n]) }}" y="{{ $tinggi - 12 }}" text-anchor="middle" class="batas">{{ $dari[$n] }}</text>@endif
    @endforeach
    <line x1="{{ $xs }}" x2="{{ $xs }}" y1="{{ $y($i) - 4 }}" y2="{{ $y($i) - $tiang }}" class="tiang"/>
    <path d="M{{ $xs }} {{ $y($i) - $tiang }}h{{ $arah * $bl }}v{{ $bt }}h{{ -$arah * $bl }}z" class="bendera"/>
    <text x="{{ $xs + $arah * $bl / 2 }}" y="{{ $y($i) - $tiang + $bt * .72 }}" text-anchor="middle" class="nilai-bendera">{{ angka($persen) }}</text>
</svg>
