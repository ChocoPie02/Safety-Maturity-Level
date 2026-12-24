@props(['judul', 'tamu' => false, 'lebar' => false, 'polos' => false])
@php
    $nama = \App\Support\Pengaturan::ambil('nama_aplikasi');
    $logo = \App\Support\Pengaturan::alamatLogo();
    $pengguna = auth()->user();
@endphp
<!DOCTYPE html>
<html lang="id" style="--utama: {{ \App\Support\Pengaturan::ambil('warna') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $judul }} - {{ $nama }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @vite('resources/css/app.css')
    {{ $kepala ?? '' }}
</head>
<body>
@unless ($polos)<header class="atas flex items-center justify-between gap-3 bg-tua px-3 text-white sm:px-10">
    <a href="{{ route('beranda') }}" class="flex min-h-[52px] items-center gap-2.5 font-rambu text-[1.35rem] font-bold">
        @if ($logo)
            <img src="{{ $logo }}" alt="" class="h-8 w-auto">
        @else
            <svg viewBox="0 0 26 20" class="w-[26px] fill-kuning" aria-hidden="true"><path d="M0 20v-4h7v-4h6V8h5V4h4V0h4v20z"/></svg>
        @endif
        <span @class(['max-sm:sr-only' => ! $tamu])>{{ $nama }}</span>
    </a>
    @unless ($tamu)
        <nav aria-label="Menu utama" class="flex">
            @if ($pengguna->peran() !== \App\Enums\Peran::Viewer)
                <a class="menu" href="{{ route('kerja') }}" @if (request()->routeIs('kerja*')) aria-current="page" @endif>Penilaian</a>
            @endif
            <a class="menu" href="{{ route('hasil') }}" @if (request()->routeIs('hasil*', 'dashboard')) aria-current="page" @endif>Dashboard</a>
            @if ($pengguna->admin())
                <a class="menu" href="{{ url('/admin') }}">Admin</a>
            @endif
            <form method="post" action="{{ route('keluar') }}">@csrf<button class="menu">Keluar</button></form>
        </nav>
    @endunless
</header>@endunless
<main @class(['w-full flex-1', 'mx-auto max-w-[1160px] px-4 py-8 sm:px-10' => ! $lebar])>
    @if (session('kabar'))<p @class(['kabar mb-5', 'isi-lebar my-5' => $lebar]) role="status">{{ session('kabar') }}</p>@endif
    @if (! $tamu && $errors->any())<div class="kabar salah mb-5" role="alert">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
    {{ $slot }}
</main>
</body>
</html>
