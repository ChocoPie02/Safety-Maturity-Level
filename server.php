<?php

/*
 * Dipakai "php artisan serve" di Codespaces, bukan di server sungguhan.
 * Server bawaan PHP mengirim berkas tampilan tanpa dikecilkan dan tanpa boleh disimpan browser,
 * sehingga lewat Codespaces ada yang gagal terkirim dan halaman tampil rusak.
 */
$publik = (string) getcwd();
$alamat = urldecode((string) (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/'));
$berkas = $alamat === '/' ? false : realpath($publik.$alamat);

if ($berkas !== false && is_file($berkas)) {
    $jenis = ['js' => 'application/javascript', 'css' => 'text/css', 'svg' => 'image/svg+xml', 'woff2' => 'font/woff2'][pathinfo($berkas, PATHINFO_EXTENSION)] ?? null;
    if (! $jenis || ! str_starts_with($berkas, realpath($publik).DIRECTORY_SEPARATOR)) {
        return false;
    }
    $isi = (string) file_get_contents($berkas);
    $tanda = '"'.md5($isi).'"';
    // Alamat yang memuat versi tidak pernah berubah isinya. Yang lain ditanyakan ulang.
    $tetap = isset($_GET['v']) || str_starts_with($alamat, '/build/assets/');
    header("Content-Type: $jenis");
    header('Cache-Control: '.($tetap ? 'public, max-age=31536000, immutable' : 'no-cache'));
    header("ETag: $tanda");
    header('Vary: Accept-Encoding');
    if (str_contains($_SERVER['HTTP_IF_NONE_MATCH'] ?? '', trim($tanda, '"'))) {
        http_response_code(304);

        return true;
    }
    if ($jenis !== 'font/woff2' && str_contains($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip')) {
        $isi = (string) gzencode($isi, 6);
        header('Content-Encoding: gzip');
    }
    header('Content-Length: '.strlen($isi));
    echo $isi;

    return true;
}

require_once $publik.'/index.php';
