<div class="b-qr" data-qr data-judul="{{ $judul }}" data-tempat="{{ $tempat }}">
    <div class="b-qr-gambar">{!! $qr !!}</div>
    <p>{{ $alamat }}</p>
    <div class="b-alat">
        <button type="button" data-qr-unduh>Unduh gambar PNG</button>
        <button type="button" data-qr-cetak>Cetak</button>
    </div>
</div>
