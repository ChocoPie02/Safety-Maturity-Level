@props(['baris', 'maks' => 100, 'target' => null, 'desimal' => 1, 'satuan' => ''])
{{-- baris: daftar {kode?, label, nilai, tulis?, warna?, catatan?, alamat?}. --}}
<ul {{ $attributes->merge(['class' => 'daftar-batang']) }}>
    @foreach ($baris as $b)
        @php($tag = isset($b['alamat']) ? 'a' : 'div')
        <li><{{ $tag }} class="batang" @isset($b['alamat']) href="{{ $b['alamat'] }}" @endisset>
            <span class="nama-batang">@isset($b['kode'])<b>{{ $b['kode'] }}</b> @endisset{{ $b['label'] }}@if ($b['catatan'] ?? null)<em>{{ $b['catatan'] }}</em>@endif</span>
            <span class="jalur" aria-hidden="true">@if ($b['nilai'] !== null && $maks > 0)<i style="width:{{ round(min(100, max(0, $b['nilai'] / $maks * 100)), 2) }}%{{ isset($b['warna']) ? ";background:{$b['warna']}" : '' }}"></i>@endif @if ($target !== null)<b style="left:{{ round($target / $maks * 100, 2) }}%"></b>@endif</span>
            <span class="persen">{{ $b['tulis'] ?? ($b['nilai'] === null ? 'N/A' : angka($b['nilai'], $desimal).$satuan) }}</span>
        </{{ $tag }}></li>
    @endforeach
</ul>
