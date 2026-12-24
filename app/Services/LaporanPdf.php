<?php

namespace App\Services;

use App\Models\AssessmentPeriod;
use App\Penilaian\Banding;
use App\Penilaian\HasilPeriode;
use App\Support\Pengaturan;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Laporan ringkas untuk rapat tinjauan manajemen. Angkanya sama dengan dashboard. */
class LaporanPdf
{
    public static function buat(AssessmentPeriod $p): Response
    {
        return response(self::isi($p), 200, [
            'Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store',
            'Content-Disposition' => 'attachment; filename="'.self::nama($p, 'pdf').'"',
        ]);
    }

    public static function nama(AssessmentPeriod $p, string $jenis): string
    {
        return Str::slug("sml {$p->site->name} {$p->nama}").".$jenis";
    }

    private static function isi(AssessmentPeriod $p): string
    {
        $h = HasilPeriode::tampil($p);
        $logo = Pengaturan::ambil('logo');
        $html = view('laporan.sml', [
            'p' => $p, 'h' => $h, 'banding' => Banding::ringkas($h), 'program' => $p->program()->with('parameter')->get(), 'nama' => Pengaturan::ambil('nama_aplikasi'), 'warna' => Pengaturan::ambil('warna'),
            'logo' => $logo && Storage::disk('public')->exists($logo) ? 'data:'.Storage::disk('public')->mimeType($logo).';base64,'.base64_encode((string) Storage::disk('public')->get($logo)) : null,
        ])->render();

        $simpan = storage_path('framework/cache/pdf');
        is_dir($simpan) || mkdir($simpan, 0755, true);
        // Laporan memuat tulisan pengguna, jadi pembuat PDF tidak boleh menjalankan kode atau membuka alamat luar.
        $pdf = new Dompdf(new Options([
            'isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isJavascriptEnabled' => false, 'chroot' => [resource_path('huruf')],
            'fontDir' => $simpan, 'fontCache' => $simpan, 'tempDir' => $simpan, 'defaultFont' => 'Barlow',
        ]));
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();
        $kanvas = $pdf->getCanvas();
        $kanvas->page_text(36, 812, "{$p->site->name}, {$p->nama}", $pdf->getFontMetrics()->getFont('Barlow'), 8, [.32, .39, .42]);
        $kanvas->page_text(500, 812, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', $pdf->getFontMetrics()->getFont('Barlow'), 8, [.32, .39, .42]);

        return (string) $pdf->output();
    }
}
