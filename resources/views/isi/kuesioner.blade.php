<x-tata-isi :judul="$data['judul']">
    <noscript><h1>Halaman tidak bisa dijalankan</h1><p>Nyalakan JavaScript di browser ini, atau buka link dengan Chrome.</p></noscript>
    <script type="application/json" id="data-isi">{!! json_encode(['data' => $data, 'alamat' => $alamat], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) !!}</script>
    @vite('resources/js/isi.js')
</x-tata-isi>
