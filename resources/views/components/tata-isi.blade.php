@props(['judul'])
@php($nama = \App\Support\Pengaturan::ambil('nama_aplikasi'))
@php($logo = \App\Support\Pengaturan::alamatLogo())
<!DOCTYPE html>
<html lang="id" style="--utama: {{ \App\Support\Pengaturan::ambil('warna') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $judul }} - {{ $nama }}</title>
    @vite('resources/css/isi.css')
</head>
<body>
<header>
    @if ($logo)
        <img src="{{ $logo }}" alt="">
    @else
        <svg viewBox="0 0 26 20" aria-hidden="true"><path d="M0 20v-4h7v-4h6V8h5V4h4V0h4v20z"/></svg>
    @endif
    <span>{{ $nama }}</span>
</header>
<main id="isi">{{ $slot }}</main>
</body>
</html>
