<?php

namespace App\Dashboard;

use App\Enums\JenisBlok;
use App\Enums\JenisPertanyaan;
use App\Enums\Peran;
use App\Enums\StatusPeriode;
use App\Kuesioner\Rekap;
use App\Models\AssessmentPeriod;
use App\Models\ButirJawaban;
use App\Models\Kuesioner;
use App\Models\PeriodResult;
use App\Models\Pertanyaan;
use App\Models\Respon;
use App\Models\ResponseContext;
use App\Models\User;
use App\Services\EksporJawaban;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Menghitung isi blok dari jawaban yang boleh dibaca pengguna ini. Batas site diterapkan di sini, bukan di tampilan,
 * dan angka yang berasal dari kurang dari 5 jawaban tidak pernah dikirim.
 *
 * @phpstan-import-type Blok from Papan
 *
 * @phpstan-type Baris array{label: string, n: int, nilai: float|null}
 * @phpstan-type HasilBlok array{pesan?: string, nilai?: float, satuan?: string, desimal?: int, n?: int, baris?: list<Baris>, min?: float, maks?: float, sisa?: int, rata?: bool, kepala?: string}
 */
final class Data
{
    /** @var Collection<string, Pertanyaan> */
    private readonly Collection $soal;

    /** @var array{site: int|null, departemen: int|null, periode: int|null, bulan: string|null} */
    public readonly array $saring;

    private ?string $alasan = null;

    private ?int $jumlah = null;

    /** @param array<mixed> $saring isian dari alamat halaman, belum diperiksa */
    public function __construct(private readonly Kuesioner $k, private readonly User $user, array $saring = [])
    {
        $this->soal = Papan::soal($k);
        $angka = fn (string $x): ?int => is_string($saring[$x] ?? null) && ctype_digit($saring[$x]) ? (int) $saring[$x] : null;
        $bulan = $saring['bulan'] ?? null;
        $this->saring = [
            'site' => $angka('site'), 'departemen' => $angka('departemen'), 'periode' => $angka('periode'),
            'bulan' => is_string($bulan) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan) ? $bulan : null,
        ];
    }

    /** @return Builder<Respon> */
    private function boleh(): Builder
    {
        return EksporJawaban::yangBolehDilihat($this->k, $this->user)->whereRelation('konteks', 'sah', true)
            // Pembaca dashboard menunggu sampai periodenya dipublikasikan.
            ->when($this->user->peran() === Peran::Viewer, fn (Builder $q) => $q->whereHas('konteks', fn (Builder $q) => $q->where(fn (Builder $q) => $q->whereNull('period_id')->orWhereRelation('periode', 'status', StatusPeriode::Terbit))));
    }

    /** @return Builder<Respon> */
    private function jawaban(?string $tanpa = null): Builder
    {
        $s = $tanpa ? [...$this->saring, $tanpa => null] : $this->saring;
        $awal = $s['bulan'] ? Carbon::createFromFormat('!Y-m', $s['bulan']) : null;

        return $this->boleh()
            ->when($s['site'], fn (Builder $q, int $x) => $q->whereRelation('konteks', 'site_id', $x))
            ->when($s['departemen'], fn (Builder $q, int $x) => $q->whereRelation('konteks', 'department_id', $x))
            ->when($s['periode'], fn (Builder $q, int $x) => $q->whereRelation('konteks', 'period_id', $x))
            ->when($awal, fn (Builder $q, Carbon $x) => $q->where('created_at', '>=', $x)->where('created_at', '<', $x->copy()->addMonth()));
    }

    public function jumlah(): int
    {
        return $this->jumlah ??= $this->jawaban()->count();
    }

    /** Penjelasan jika hasil saringan tidak boleh ditampilkan, atau null. */
    public function ditahan(): ?string
    {
        return $this->alasan ??= (function (): string {
            $n = $this->jumlah();
            $min = EksporJawaban::MINIMAL;
            if ($n < $min) {
                return $n ? "Jawaban untuk pilihan ini kurang dari $min, jadi hasilnya belum ditampilkan supaya pengisinya tidak bisa ditebak." : 'Belum ada jawaban untuk pilihan ini.';
            }
            // Jika sisanya sedikit, jawaban mereka bisa dihitung dari selisih dengan hasil tanpa saringan.
            foreach (['site', 'departemen'] as $x) {
                $sisa = $this->saring[$x] ? $this->jawaban($x)->count() - $n : 0;
                if ($sisa > 0 && $sisa < $min) {
                    return "Jawaban di luar $x ini kurang dari $min. Hasilnya belum ditampilkan, karena jawaban mereka bisa dihitung dari selisihnya.";
                }
            }

            return '';
        })() ?: null;
    }

    /** @return array<string, array{nama: string, semua: string, pilihan: array<int|string, string>}> */
    public function saringan(): array
    {
        $konteks = fn (string $kunci, string $nama): array => ResponseContext::query()->whereIn('response_id', $this->boleh()->select('id'))
            ->whereNotNull($kunci)->groupBy($kunci)->selectRaw("$kunci as kunci, max($nama) as nama")->orderBy('nama')->pluck('nama', 'kunci')->all();
        $periode = AssessmentPeriod::query()->whereIn('id', ResponseContext::query()->whereIn('response_id', $this->boleh()->select('id'))->select('period_id'))
            ->with('site')->orderByDesc('mulai')->get()->mapWithKeys(fn (AssessmentPeriod $p) => [$p->id => "{$p->nama}, {$p->site->name}"])->all();
        $bulan = $periode ? [] : $this->boleh()->selectRaw("date_format(created_at, '%Y-%m') as bulan")->distinct()->orderByDesc('bulan')->pluck('bulan')->mapWithKeys(fn (string $b) => [$b => self::namaBulan($b)])->all();

        return array_filter([
            'periode' => ['nama' => 'Periode', 'semua' => 'Semua periode', 'pilihan' => $periode],
            'bulan' => ['nama' => 'Bulan', 'semua' => 'Semua bulan', 'pilihan' => $bulan],
            'site' => ['nama' => 'Site', 'semua' => 'Semua site', 'pilihan' => $this->user->semuaSite() ? $konteks('site_id', 'site_name') : []],
            'departemen' => ['nama' => 'Departemen', 'semua' => 'Semua departemen', 'pilihan' => $konteks('department_id', 'department_name')],
        ], fn (array $x, string $k) => count($x['pilihan']) > 1 || $this->saring[$k] !== null, ARRAY_FILTER_USE_BOTH);
    }

    /**
     * @param  Blok  $b
     * @return HasilBlok
     */
    public function hitung(array $b): array
    {
        $jenis = JenisBlok::tryFrom($b['jenis']);
        if ($jenis === JenisBlok::Teks) {
            return [];
        }
        if (! $jenis || $masalah = Papan::masalah($this->k, $b)) {
            return ['pesan' => 'Blok ini perlu diperbaiki di Builder: '.($masalah ?? 'jenisnya tidak dikenal.')];
        }
        if (($b['ukuran'] ?? null) === 'sml') {
            return $this->sml($jenis);
        }
        if ($alasan = $this->ditahan()) {
            return ['pesan' => $alasan];
        }

        return match ($jenis) {
            JenisBlok::Angka => $this->angka($b),
            JenisBlok::Sebaran => $this->sebaran($b),
            JenisBlok::Radar => $this->radar(),
            JenisBlok::Tren => $this->tren($b),
            JenisBlok::Tabel => $this->tabel($b),
            JenisBlok::Terlemah => $this->terlemah($b),
            JenisBlok::Batang => ($b['menurut'] ?? 'pertanyaan') === 'pertanyaan'
                ? ['baris' => $this->perSoal($this->dipakai($b)), ...$this->rentang($this->dipakai($b))]
                : [...$this->rinci($b['menurut'], $this->dipakai($b)), ...$this->rentang($this->dipakai($b))],
        };
    }

    /**
     * Pertanyaan yang dihitung. Kosong berarti semua pertanyaan berskala.
     *
     * @param  Blok  $b
     * @return Collection<int, Pertanyaan>
     */
    private function dipakai(array $b): Collection
    {
        $dipilih = $b['pertanyaan'] ?? [];

        return ($dipilih ? $this->soal->only($dipilih) : $this->soal->filter(fn (Pertanyaan $p) => $p->jenis() === JenisPertanyaan::Skala))->values();
    }

    /**
     * Ujung sumbu grafik.
     *
     * @param  Collection<int, Pertanyaan>  $soal
     * @return array{min: float, maks: float}
     */
    private function rentang(Collection $soal): array
    {
        $p = $soal->first();
        if ($p?->jenis() !== JenisPertanyaan::Angka) {
            return ['min' => 1.0, 'maks' => 5.0];
        }
        $maks = $p->opsi('maks') ?? ButirJawaban::query()->where('field_id', $p->id)->whereIn('response_id', $this->jawaban()->select('id'))->selectRaw('max(cast(response as decimal(20, 4))) as x')->value('x');

        return ['min' => 0.0, 'maks' => max(1.0, (float) $maks)];
    }

    /**
     * @param  Blok  $b
     * @return HasilBlok
     */
    private function angka(array $b): array
    {
        if ($b['ukuran'] === 'jumlah') {
            return ['nilai' => (float) $this->jumlah(), 'desimal' => 0, 'satuan' => '', 'n' => $this->jumlah()];
        }
        if ($b['ukuran'] === 'persen') {
            [$n, $nilai] = $this->pilihan($p = $this->dipakai($b)->firstOrFail());
            if ($n < EksporJawaban::MINIMAL) {
                return ['pesan' => self::sedikit()];
            }
            // Pada pilihan ganda, satu orang yang memilih dua jawaban tetap dihitung satu orang.
            $cocok = array_sum(array_filter($nilai, fn (int|string $x) => (bool) array_intersect($p->jenis() === JenisPertanyaan::Ganda ? (array) json_decode((string) $x, true) : [(string) $x], $b['nilai'] ?? []), ARRAY_FILTER_USE_KEY));

            return ['nilai' => $cocok / $n * 100, 'desimal' => 0, 'satuan' => '%', 'n' => $n];
        }
        $r = $this->rata($this->dipakai($b));

        return $r['n'] < EksporJawaban::MINIMAL ? ['pesan' => self::sedikit()] : ['nilai' => (float) $r['nilai'], 'desimal' => 2, 'satuan' => '', 'n' => $r['n']];
    }

    /**
     * @param  Blok  $b
     * @return HasilBlok
     */
    private function sebaran(array $b): array
    {
        [$n, $nilai] = $this->pilihan($p = $this->dipakai($b)->firstOrFail());

        return $n < EksporJawaban::MINIMAL ? ['pesan' => self::sedikit()] : ['n' => $n, 'baris' => array_map(fn (array $x) => ['label' => $x['label'], 'n' => $x['n'], 'nilai' => $x['persen']], Rekap::batang($p, $nilai, $n))];
    }

    /** @return HasilBlok */
    private function radar(): array
    {
        $baris = [];
        foreach ($this->k->sections as $s) {
            $soal = $s->fields->filter(fn (Pertanyaan $p) => $p->jenis() === JenisPertanyaan::Skala)->values()->toBase();
            if ($soal->isNotEmpty()) {
                $baris[] = self::aman(['label' => $s->name, ...$this->rata($soal)]);
            }
        }

        return ['baris' => $baris];
    }

    /**
     * @param  Blok  $b
     * @return HasilBlok
     */
    private function terlemah(array $b): array
    {
        $baris = array_filter($this->perSoal($this->dipakai($b)), fn (array $x) => $x['nilai'] !== null);
        usort($baris, fn (array $a, array $z) => $a['nilai'] <=> $z['nilai']);

        return $baris ? ['baris' => array_slice($baris, 0, $b['banyak'] ?? 5), 'min' => 1.0, 'maks' => 5.0] : ['pesan' => self::sedikit()];
    }

    /**
     * @param  Blok  $b
     * @return HasilBlok
     */
    private function tabel(array $b): array
    {
        $soal = $this->dipakai($b);

        return [...$this->rinci($b['menurut'] ?? 'site', $soal), 'rata' => $soal->isNotEmpty(), 'kepala' => Papan::rincian($this->k)[$b['menurut'] ?? 'site']];
    }

    /**
     * @param  Blok  $b
     * @return HasilBlok
     */
    private function tren(array $b): array
    {
        $soal = ($b['ukuran'] ?? 'rata') === 'jumlah' ? collect() : $this->dipakai($b);
        $periode = ($b['menurut'] ?? 'bulan') === 'periode';
        $baris = $this->kumpul($periode ? 'c.period_id' : "date_format(r.created_at, '%Y-%m')", $soal);
        $urut = $periode ? AssessmentPeriod::query()->with('site')->whereIn('id', $baris->pluck('kunci')->filter())->orderBy('mulai')->get() : collect();
        $satu = $urut->pluck('site_id')->unique()->count() < 2;
        $nama = $urut->mapWithKeys(fn (AssessmentPeriod $p) => [$p->id => $satu ? $p->nama : "{$p->site->name} {$p->nama}"])->all();
        $letak = array_flip(array_keys($nama));
        $hasil = $baris->filter(fn (object $x) => $x->kunci !== null && $x->n >= EksporJawaban::MINIMAL)->sortBy(fn (object $x) => $periode ? $letak[$x->kunci] ?? 0 : $x->kunci)->take(-24)
            ->map(fn (object $x) => ['label' => $periode ? $nama[$x->kunci] ?? '-' : self::namaBulan((string) $x->kunci, 'M Y'), 'n' => $x->n, 'nilai' => $soal->isEmpty() ? (float) $x->n : $x->nilai])->values()->all();

        return ! $hasil ? ['pesan' => self::sedikit()] : ['baris' => $hasil, 'desimal' => $soal->isEmpty() ? 0 : 2, ...($soal->isEmpty() ? ['min' => 0.0, 'maks' => (float) max(array_column($hasil, 'n'))] : $this->rentang($soal))];
    }

    /** @return HasilBlok skor SML yang sudah dipublikasikan */
    private function sml(JenisBlok $jenis): array
    {
        $hasil = PeriodResult::query()->berlaku()->with('periode.site')->whereIn('period_id', AssessmentPeriod::query()->untuk($this->user)->where('form_id', $this->k->id)->where('status', StatusPeriode::Terbit)
            ->when($this->saring['site'], fn (Builder $q, int $x) => $q->where('site_id', $x))->when($this->saring['periode'], fn (Builder $q, int $x) => $q->whereKey($x))->select('id'))
            ->get(['id', 'period_id', 'persen'])->sortBy('periode.selesai')->values();
        if ($hasil->isEmpty()) {
            return ['pesan' => 'Belum ada skor SML yang dipublikasikan.'];
        }
        if ($jenis === JenisBlok::Batang) {
            return ['min' => 0.0, 'maks' => 100.0, 'satuan' => '%', 'baris' => $hasil->groupBy('periode.site_id')->map(fn (Collection $x) => $x->last())->filter()->sortBy('periode.site.name')->map(fn (PeriodResult $r) => ['label' => "{$r->periode->site->name}, {$r->periode->nama}", 'n' => 0, 'nilai' => $r->persen])->values()->all()];
        }
        if ($hasil->pluck('periode.site_id')->unique()->count() > 1) {
            return ['pesan' => 'Pilih satu site dahulu untuk melihat skor SML.'];
        }

        return $jenis === JenisBlok::Angka ? ['nilai' => $hasil->last()->persen ?? 0.0, 'satuan' => '%', 'desimal' => 2]
            : ['min' => 0.0, 'maks' => 100.0, 'satuan' => '%', 'desimal' => 1, 'baris' => $hasil->map(fn (PeriodResult $r) => ['label' => $r->periode->nama, 'n' => 0, 'nilai' => $r->persen])->all()];
    }

    /** @return array{int, array<string, int>} jumlah orang yang menjawab, dan berapa kali tiap jawaban */
    private function pilihan(Pertanyaan $p): array
    {
        $nilai = [];
        foreach (ButirJawaban::query()->toBase()->where('field_id', $p->id)->whereIn('response_id', $this->jawaban()->select('id'))->groupBy('response')->selectRaw('response, count(*) as n')->get() as $x) {
            $nilai[(string) $x->response] = (int) $x->n;
        }

        return [(int) array_sum($nilai), $nilai];
    }

    /**
     * Rata-rata semua jawaban pada pertanyaan ini. n adalah jumlah orangnya, bukan jumlah jawabannya.
     *
     * @param  Collection<int, Pertanyaan>  $soal
     * @return array{n: int, nilai: float|null}
     */
    private function rata(Collection $soal): array
    {
        $x = $this->kumpul('0', $soal)->first();

        return ['n' => $x->n ?? 0, 'nilai' => $x->nilai ?? null];
    }

    /**
     * @param  Collection<int, Pertanyaan>  $soal
     * @return list<Baris>
     */
    private function perSoal(Collection $soal): array
    {
        $hasil = $this->kumpul('b.field_id', $soal)->keyBy('kunci');

        return array_values($soal->map(fn (Pertanyaan $p) => self::aman(['label' => $p->name, 'n' => $hasil[$p->id]->n ?? 0, 'nilai' => $hasil[$p->id]->nilai ?? null]))->all());
    }

    /**
     * Rincian per kelompok. Kelompok kecil disembunyikan, dan bila perlu kelompok terkecil berikutnya juga,
     * supaya yang disembunyikan tidak bisa dihitung dari selisih dengan totalnya.
     *
     * @param  Collection<int, Pertanyaan>  $soal
     * @return array{baris: list<Baris>, sisa: int}|array{pesan: string}
     */
    private function rinci(?string $menurut, Collection $soal): array
    {
        [$kunci, $nama] = match ($menurut) {
            'departemen' => ['c.department_id', 'c.department_name'],
            'kelompok' => ['c.kelompok', 'c.kelompok_nama'],
            default => ['c.site_id', 'c.site_name'],
        };
        $baris = $this->kumpul($kunci, $soal, $nama)->sortByDesc('n')->values()->all();
        $sisa = 0;
        while ($baris && (end($baris)->n < EksporJawaban::MINIMAL || ($sisa > 0 && $sisa < EksporJawaban::MINIMAL))) {
            $sisa += array_pop($baris)->n;
        }
        $hasil = array_map(fn (object $x) => ['label' => $x->nama ?? 'Tidak diketahui', 'n' => $x->n, 'nilai' => $x->nilai], $baris);
        usort($hasil, fn (array $a, array $b) => strnatcasecmp($a['label'], $b['label']));

        return $hasil ? ['baris' => $hasil, 'sisa' => $sisa] : ['pesan' => self::sedikit()];
    }

    /**
     * @param  Collection<int, Pertanyaan>  $soal  kosong berarti hanya menghitung orang
     * @return Collection<int, object{kunci: int|string|null, nama: string|null, n: int, nilai: float|null}&\stdClass>
     */
    private function kumpul(string $kunci, Collection $soal, string $nama = 'null'): Collection
    {
        [$r, $b] = [(new Respon)->getTable(), (new ButirJawaban)->getTable()];
        $q = DB::table("$r as r")->join('response_contexts as c', 'c.response_id', '=', 'r.id')->whereIn('r.id', $this->jawaban()->select('id'));
        if ($soal->isNotEmpty()) {
            $q->join("$b as b", 'b.response_id', '=', 'r.id')->whereIn('b.field_id', $soal->pluck('id')->all());
        }

        return $q->groupByRaw($kunci === '0' ? 'null' : $kunci)->selectRaw("$kunci as kunci, max($nama) as nama, count(distinct r.id) as n, ".($soal->isEmpty() ? 'null' : 'avg(cast(b.response as decimal(20, 4)))').' as nilai')->get()
            ->map(fn (object $x) => (object) ['kunci' => is_int($x->kunci) ? $x->kunci : ($x->kunci === null ? null : (string) $x->kunci), 'nama' => $x->nama === null ? null : (string) $x->nama, 'n' => (int) $x->n, 'nilai' => $x->nilai === null ? null : (float) $x->nilai]);
    }

    /**
     * @param  Baris  $x
     * @return Baris
     */
    private static function aman(array $x): array
    {
        return $x['n'] < EksporJawaban::MINIMAL ? ['label' => $x['label'], 'n' => 0, 'nilai' => null] : $x;
    }

    private static function sedikit(): string
    {
        return 'Jawabannya kurang dari '.EksporJawaban::MINIMAL.', jadi belum ditampilkan.';
    }

    private static function namaBulan(string $b, string $bentuk = 'F Y'): string
    {
        return Str::ucfirst(Carbon::createFromFormat('!Y-m', $b)?->translatedFormat($bentuk) ?? $b);
    }
}
