@props(['level'])
@php($l = $level ? App\Skor\MaturityLevel::from($level) : null)
<span class="chip">@if ($l)<i style="background:{{ $l->warna() }}"></i>{{ $l->name }}@else Belum ada @endif</span>
