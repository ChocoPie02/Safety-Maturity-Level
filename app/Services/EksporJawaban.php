<?php

namespace App\Services;

use App\Models\Kuesioner;
use App\Models\Respon;
use App\Models\ResponseContext;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Jawaban yang boleh dilihat seorang admin, dan unduhannya. Keduanya memakai batas yang sama. */
class EksporJawaban
{
    public const MINIMAL = 5;

    /** @return Builder<Respon> */
    public static function yangBolehDilihat(Kuesioner $k, User $user): Builder
    {
        $kumpulan = ResponseContext::query()->whereIn('response_id', $k->responses()->select('id'))
            ->when(! $user->adminPusat(), fn (Builder $q) => $q->where('site_id', $user->site_id))
            ->groupBy('site_id', 'period_id')
            // Dengan identitas, daftar hadir diketahui. Site atau periode yang jawabannya sedikit ditahan supaya pengisinya tidak bisa ditebak.
            ->when($k->punyaIdentitas(), fn (Builder $q) => $q->havingRaw('count(*) >= ?', [self::MINIMAL]))
            ->get(['site_id', 'period_id']);

        return Respon::query()->where('form_id', $k->id)->when($kumpulan->isEmpty(), fn (Builder $q) => $q->whereRaw('1 = 0'))
            ->whereHas('konteks', fn (Builder $q) => $q->where(function (Builder $q) use ($kumpulan): void {
                foreach ($kumpulan as $x) {
                    $q->orWhere(fn (Builder $q) => $q->where('site_id', $x->site_id)->where('period_id', $x->period_id));
                }
            }));
    }

    /**
     * Nama kelompok yang boleh ditampilkan di baris satu jawaban. Kelompok kecil disamarkan jika pengisinya bisa ditebak dari daftar hadir.
     *
     * @return Closure(ResponseContext): ?string
     */
    public static function namaKelompok(Kuesioner $k): Closure
    {
        if (! $k->punyaIdentitas()) {
            return fn (ResponseContext $c) => $c->kelompok_nama;
        }
        $cukup = ResponseContext::query()->whereIn('response_id', $k->responses()->select('id'))->whereNotNull('kelompok')->groupBy('site_id', 'period_id', 'kelompok')
            ->havingRaw('count(*) >= ?', [self::MINIMAL])->get(['site_id', 'period_id', 'kelompok'])->map(fn (ResponseContext $c) => "{$c->site_id}/{$c->period_id}/{$c->kelompok}")->flip();

        return fn (ResponseContext $c) => $c->kelompok === null || $cukup->has("{$c->site_id}/{$c->period_id}/{$c->kelompok}") ? $c->kelompok_nama : 'Kelompok kecil';
    }

    public static function unduh(Kuesioner $k, User $user): BinaryFileResponse
    {
        $kenal = $k->punyaIdentitas();
        $pertanyaan = $k->pertanyaan();
        $kelompok = self::namaKelompok($k);
        $berkas = (string) tempnam(sys_get_temp_dir(), 'jawaban');
        $umum = [];
        if (! $kenal) {
            foreach (self::yangBolehDilihat($k, $user)->with('konteks')->lazyById(500) as $r) {
                $umum += array_map(fn (array $u) => $u['label'], $r->konteks->data_umum);
            }
        }

        $tulis = new Writer;
        $tulis->openToFile($berkas);
        // Selalu sebagai teks, supaya jawaban yang diawali = tidak dijalankan Excel sebagai rumus.
        $baris = fn (array $isi) => $tulis->addRow(new Row(array_map(fn (mixed $x) => new StringCell((string) $x, null), $isi)));
        $baris(['Dikirim', 'Site', ...($kenal ? [] : ['Departemen']), 'Kelompok', 'Keadaan', ...($kenal ? [] : ['Jabatan', ...array_values($umum)]), ...$pertanyaan->pluck('name')->all()]);

        foreach (self::yangBolehDilihat($k, $user)->with(['konteks', 'fieldsResponses'])->lazyById(500) as $r) {
            $c = $r->konteks;
            $jawab = $r->fieldsResponses->pluck('response', 'field_id');
            $baris([
                $r->created_at->format($kenal ? 'Y-m' : 'Y-m-d H:i'), $c->site_name, ...($kenal ? [] : [$c->department_name]), $kelompok($c), $c->sah ? 'Sah' : 'Tidak sah',
                ...($kenal ? [] : [$c->jabatan_nama, ...array_map(fn (string $x) => $c->data_umum[$x]['nilai'] ?? '', array_keys($umum))]),
                ...$pertanyaan->map(fn ($p) => isset($jawab[$p->id]) ? $p->jenis()->tampilkan($jawab[$p->id], $p->options ?? []) : '')->all(),
            ]);
        }
        $tulis->close();

        return response()->download($berkas, 'jawaban-'.Str::slug($k->name).'-'.now()->format('Y-m-d').'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend();
    }
}
