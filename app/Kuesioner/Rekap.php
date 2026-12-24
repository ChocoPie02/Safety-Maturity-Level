<?php

namespace App\Kuesioner;

use App\Enums\JenisPertanyaan;
use App\Models\AssessmentPeriod;
use App\Models\ButirJawaban;
use App\Models\Kuesioner;
use App\Models\Pertanyaan;
use App\Models\Respon;
use App\Models\ResponseContext;
use App\Models\User;
use App\Services\EksporJawaban;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Hitungan jawaban satu kuesioner menurut saringan. Memakai batas yang sama dengan tab Jawaban,
 * dan kelompok yang jawabannya sedikit tidak dirinci supaya pengisinya tidak bisa ditebak.
 *
 * @phpstan-type Batang array{label: string, n: int, persen: float}
 * @phpstan-type Banding array{nama: string, n: int, rata: float}
 * @phpstan-type Soal array{p: Pertanyaan, n: int, batang: list<Batang>, angka: array<string, string>, tulisan: list<string>, banding: array{Kelompok?: non-empty-list<Banding>, Site?: non-empty-list<Banding>}}
 */
class Rekap
{
    public const TULISAN = 50;

    public function __construct(
        private readonly Kuesioner $k,
        private readonly User $user,
        private readonly ?int $site = null,
        private readonly ?string $kelompok = null,
        private readonly ?string $bulan = null,
        private readonly ?int $periode = null,
    ) {}

    /** @return Builder<Respon> */
    private function jawaban(): Builder
    {
        $awal = $this->bulan && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->bulan) ? Carbon::createFromFormat('!Y-m', $this->bulan) : null;

        return EksporJawaban::yangBolehDilihat($this->k, $this->user)->whereRelation('konteks', 'sah', true)
            ->when($this->periode, fn (Builder $q) => $q->whereRelation('konteks', 'period_id', $this->periode))
            ->when($this->site, fn (Builder $q) => $q->whereRelation('konteks', 'site_id', $this->site))
            ->when($this->kelompok, fn (Builder $q) => $q->whereRelation('konteks', 'kelompok', $this->kelompok))
            ->when($awal, fn (Builder $q) => $q->where('created_at', '>=', $awal)->where('created_at', '<', $awal->copy()->addMonth()));
    }

    public function jumlah(): int
    {
        return $this->jawaban()->count();
    }

    /** Hasil saringan terlalu sedikit untuk ditampilkan. */
    public function ditahan(): bool
    {
        $n = $this->jumlah();

        return ($this->site || $this->kelompok || $this->bulan || $this->periode) && $n > 0 && $n < EksporJawaban::MINIMAL;
    }

    /** @return array{periode: array<int, string>, site: array<int, string>, kelompok: array<string, string>, bulan: array<string, string>} */
    public function saringan(): array
    {
        $semua = EksporJawaban::yangBolehDilihat($this->k, $this->user);
        $konteks = fn (string $kunci, string $nama): array => ResponseContext::query()->whereIn('response_id', (clone $semua)->select('id'))
            ->whereNotNull($kunci)->groupBy($kunci)->selectRaw("$kunci as kunci, max($nama) as nama")->orderBy('nama')->pluck('nama', 'kunci')->all();

        return [
            'periode' => AssessmentPeriod::query()->where('form_id', $this->k->id)->whereIn('id', ResponseContext::query()->whereIn('response_id', (clone $semua)->select('id'))->select('period_id'))
                ->with('site')->orderByDesc('mulai')->get()->mapWithKeys(fn (AssessmentPeriod $p) => [$p->id => "{$p->nama}, {$p->site->name}"])->all(),
            'site' => $this->user->adminPusat() ? $konteks('site_id', 'site_name') : [],
            'kelompok' => $konteks('kelompok', 'kelompok_nama'),
            'bulan' => (clone $semua)->selectRaw("date_format(created_at, '%Y-%m') as bulan")->distinct()->orderByDesc('bulan')->pluck('bulan')
                ->mapWithKeys(fn (string $b) => [$b => Carbon::createFromFormat('!Y-m', $b)?->translatedFormat('F Y') ?? $b])->all(),
        ];
    }

    /** @return array<int, Soal> kunci: id pertanyaan */
    public function soal(): array
    {
        $tertulis = [JenisPertanyaan::Teks, JenisPertanyaan::Paragraf];
        $pertanyaan = $this->k->pertanyaan();
        $terhitung = $pertanyaan->reject(fn (Pertanyaan $p) => in_array($p->jenis(), $tertulis, true));
        $berangka = $pertanyaan->filter(fn (Pertanyaan $p) => in_array($p->jenis(), [JenisPertanyaan::Skala, JenisPertanyaan::Angka], true));

        $hitung = ButirJawaban::query()->toBase()->whereIn('field_id', $terhitung->modelKeys())->whereIn('response_id', $this->jawaban()->select('id'))
            ->groupBy('field_id', 'response')->selectRaw('field_id, response, count(*) as n')->get()->groupBy('field_id');
        $banding = array_filter([
            'Kelompok' => $this->kelompok ? null : $this->banding($berangka->modelKeys(), 'kelompok', 'kelompok_nama'),
            'Site' => $this->site || ! $this->user->adminPusat() ? null : $this->banding($berangka->modelKeys(), 'site_id', 'site_name'),
        ]);

        $hasil = [];
        foreach ($pertanyaan as $p) {
            $tulis = in_array($p->jenis(), $tertulis, true);
            $nilai = [];
            foreach ($hitung->get($p->id, []) as $b) {
                $nilai[(string) $b->response] = (int) $b->n;
            }
            $n = $tulis ? $this->tulisan($p)->count() : (int) array_sum($nilai);
            $hasil[$p->id] = [
                'p' => $p, 'n' => $n, 'batang' => self::batang($p, $nilai, $n), 'angka' => $nilai ? $this->angka($p, $nilai, $n) : [],
                'tulisan' => $tulis ? array_values($this->tulisan($p)->latest('id')->limit(self::TULISAN)->get()->map(fn (ButirJawaban $b): string => $b->response)->sort()->all()) : [],
                'banding' => array_filter(array_map(fn (array $b) => $b[$p->id] ?? [], $banding), fn (array $b) => count($b) > 1),
            ];
        }

        return $hasil;
    }

    /** @return Builder<ButirJawaban> */
    private function tulisan(Pertanyaan $p): Builder
    {
        return ButirJawaban::query()->where('field_id', $p->id)->whereIn('response_id', $this->jawaban()->select('id'));
    }

    /**
     * Jumlah dan persen tiap pilihan jawaban.
     *
     * @param  array<string, int>  $nilai  jawaban yang tersimpan => berapa kali
     * @return list<Batang>
     */
    public static function batang(Pertanyaan $p, array $nilai, int $n): array
    {
        if (! $p->jenis()->berpilihan()) {
            return [];
        }
        if ($p->jenis() === JenisPertanyaan::Ganda) {
            $satu = [];
            foreach ($nilai as $gabung => $kali) {
                foreach ((array) json_decode((string) $gabung, true) as $x) {
                    $satu[$x] = ($satu[$x] ?? 0) + $kali;
                }
            }
            $nilai = $satu;
        }
        $hasil = [];
        foreach ($p->pilihan() as $kunci => $label) {
            $kali = $nilai[$kunci] ?? 0;
            $hasil[] = ['label' => $p->jenis() === JenisPertanyaan::Skala ? "$kunci - $label" : $label, 'n' => $kali, 'persen' => $n ? $kali / $n * 100 : 0.0];
        }

        return $hasil;
    }

    /**
     * @param  array<string, int>  $nilai
     * @return array<string, string>
     */
    private function angka(Pertanyaan $p, array $nilai, int $n): array
    {
        ksort($nilai, $p->jenis() === JenisPertanyaan::Tanggal ? SORT_STRING : SORT_NUMERIC);
        $kunci = array_map(strval(...), array_keys($nilai));
        [$awal, $akhir] = [$kunci[0], $kunci[count($kunci) - 1]];

        return match ($p->jenis()) {
            JenisPertanyaan::Skala => ['Rata-rata' => self::tulis($this->rata($nilai, $n))],
            JenisPertanyaan::Angka => [
                'Rata-rata' => self::tulis($this->rata($nilai, $n)), 'Nilai tengah' => self::tulis($this->tengah($nilai, $n)),
                'Terkecil' => self::tulis((float) $awal), 'Terbesar' => self::tulis((float) $akhir),
            ],
            JenisPertanyaan::Tanggal => ['Paling awal' => $p->jenis()->tampilkan($awal, []), 'Paling akhir' => $p->jenis()->tampilkan($akhir, [])],
            default => [],
        };
    }

    /** @param array<string, int> $nilai */
    private function rata(array $nilai, int $n): float
    {
        return array_sum(array_map(fn (int|string $x, int $kali): float => (float) $x * $kali, array_keys($nilai), $nilai)) / $n;
    }

    /** @param array<string, int> $nilai sudah urut */
    private function tengah(array $nilai, int $n): float
    {
        $ke = function (int $posisi) use ($nilai): float {
            foreach ($nilai as $x => $kali) {
                if (($posisi -= $kali) <= 0) {
                    return (float) $x;
                }
            }

            return 0.0;
        };

        return ($ke(intdiv($n + 1, 2)) + $ke(intdiv($n + 2, 2))) / 2;
    }

    /**
     * @param  list<int>  $pertanyaan
     * @return array<int, list<Banding>> kunci: id pertanyaan
     */
    private function banding(array $pertanyaan, string $kunci, string $nama): array
    {
        $butir = (new ButirJawaban)->getTable();

        return ButirJawaban::query()->toBase()->join('response_contexts as c', 'c.response_id', '=', "$butir.response_id")
            ->whereIn("$butir.field_id", $pertanyaan)->whereIn("$butir.response_id", $this->jawaban()->select('id'))->whereNotNull("c.$kunci")
            ->groupBy("$butir.field_id", "c.$kunci")->havingRaw('count(*) >= ?', [EksporJawaban::MINIMAL])
            ->selectRaw("$butir.field_id, max(c.$nama) as nama, count(*) as n, avg(cast($butir.response as decimal(20, 4))) as rata")->orderBy('nama')->get()
            ->groupBy('field_id')->map(fn (Collection $b) => $b->map(fn (object $x) => ['nama' => (string) $x->nama, 'n' => (int) $x->n, 'rata' => (float) $x->rata])->values()->all())->all();
    }

    public static function tulis(float $x): string
    {
        return rtrim(rtrim(number_format($x, 2, ',', '.'), '0'), ',');
    }
}
