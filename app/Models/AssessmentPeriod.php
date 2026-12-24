<?php

namespace App\Models;

use App\Enums\IzinModul;
use App\Enums\JenisPeriode;
use App\Enums\StatusPeriode;
use App\Sampling\Sampel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Satu penilaian SML untuk satu site.
 *
 * @phpstan-import-type Kelompok from Sampel
 *
 * @property int $id
 * @property int $site_id
 * @property int $form_id
 * @property int|null $dasar_id
 * @property string $nama
 * @property Carbon $mulai
 * @property Carbon $selesai
 * @property JenisPeriode $jenis
 * @property StatusPeriode $status
 * @property-read Site $site
 * @property-read Kuesioner $kuesioner
 * @property-read AssessmentPeriod|null $dasar
 * @property-read Collection<int, Indicator> $indikator
 * @property-read Collection<int, PeriodTeamMember> $tim
 * @property-read Collection<int, SamplingGroup> $sampel
 * @property-read PeriodResult|null $hasilBerlaku
 * @property-read Collection<int, ImprovementProgram> $program
 */
#[Fillable(['site_id', 'form_id', 'dasar_id', 'nama', 'mulai', 'selesai', 'jenis', 'status', 'user_id'])]
class AssessmentPeriod extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'draf', 'jenis' => 'penuh'];

    /** @return BelongsTo<Site, $this> */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /** @return BelongsTo<Kuesioner, $this> */
    public function kuesioner(): BelongsTo
    {
        return $this->belongsTo(Kuesioner::class, 'form_id');
    }

    /** @return BelongsTo<AssessmentPeriod, $this> */
    public function dasar(): BelongsTo
    {
        return $this->belongsTo(self::class, 'dasar_id');
    }

    /** @return BelongsToMany<Indicator, $this> */
    public function indikator(): BelongsToMany
    {
        return $this->belongsToMany(Indicator::class, 'period_indicators', 'period_id', 'indicator_id')->orderBy('sort');
    }

    /** @return HasMany<PeriodTeamMember, $this> */
    public function tim(): HasMany
    {
        return $this->hasMany(PeriodTeamMember::class, 'period_id')->orderBy('id');
    }

    /** @return HasMany<SamplingGroup, $this> */
    public function sampel(): HasMany
    {
        return $this->hasMany(SamplingGroup::class, 'period_id')->orderBy('urutan');
    }

    /** @return HasMany<ShareLink, $this> */
    public function links(): HasMany
    {
        return $this->hasMany(ShareLink::class, 'period_id');
    }

    /** @return HasMany<AssessmentSession, $this> */
    public function isian(): HasMany
    {
        return $this->hasMany(AssessmentSession::class, 'period_id');
    }

    /** @return HasMany<PeriodResult, $this> */
    public function hasil(): HasMany
    {
        return $this->hasMany(PeriodResult::class, 'period_id');
    }

    /** @return HasOne<PeriodResult, $this> */
    public function hasilBerlaku(): HasOne
    {
        return $this->hasOne(PeriodResult::class, 'period_id')->whereNull('ditarik_pada');
    }

    /** @return HasMany<ImprovementProgram, $this> */
    public function program(): HasMany
    {
        return $this->hasMany(ImprovementProgram::class, 'period_id')->orderByDesc('dampak');
    }

    /** @return HasMany<Calibration, $this> */
    public function latihan(): HasMany
    {
        return $this->hasMany(Calibration::class, 'period_id')->latest('id');
    }

    /** @return HasMany<PeriodLog, $this> */
    public function catatan(): HasMany
    {
        return $this->hasMany(PeriodLog::class, 'period_id')->latest('id');
    }

    public function catat(string $kejadian, ?string $rincian = null, ?string $alasan = null): void
    {
        $this->catatan()->create(['user_id' => auth()->id(), 'kejadian' => $kejadian, 'rincian' => $rincian, 'alasan' => $alasan]);
    }

    public function terbuka(): bool
    {
        return $this->status === StatusPeriode::Dibuka;
    }

    /** @return list<string> */
    public function kodeIndikator(): array
    {
        return array_values($this->indikator->pluck('code')->all());
    }

    /**
     * Butir yang dinilai pada periode ini. Penilaian sebagian hanya memuat indikator yang dipilih.
     *
     * @return Builder<ItemMethod>
     */
    public function butir(): Builder
    {
        return ItemMethod::query()->whereHas('item', fn (Builder $q) => $q->where('is_active', true)
            ->whereHas('parameter', fn (Builder $q) => $q->whereIn('indicator_id', $this->indikator->modelKeys())));
    }

    /** Menghitung ulang target dari daftar karyawan dan bagian Sampling di Builder. */
    public function siapkanSampel(): void
    {
        $this->tulisSampel(Sampel::untuk($this->kuesioner, $this->site_id));
    }

    /** @param list<Kelompok> $kelompok */
    public function tulisSampel(array $kelompok): void
    {
        DB::transaction(function () use ($kelompok): void {
            $this->sampel()->delete();
            foreach ($kelompok as $i => $g) {
                $this->sampel()->create([...array_diff_key($g, ['jabatan' => 0]), 'urutan' => $i])->jabatan()->createMany($g['jabatan']);
            }
        });
        $this->unsetRelation('sampel');
    }

    /**
     * Periode yang boleh dilihat pengguna ini. Akun tanpa site melihat semua site.
     *
     * @param  Builder<self>  $q
     */
    public function scopeUntuk(Builder $q, User $user): void
    {
        $sml = Module::query()->firstWhere('slug', 'sml');
        $boleh = $sml && ($user->bisaModul($sml, IzinModul::LihatDashboard) || $user->bisaModul($sml, IzinModul::KelolaKuesioner));
        $q->when(! $boleh, fn (Builder $q) => $q->whereRaw('1 = 0'))
            ->when(! $user->adminPusat() && $user->site_id, fn (Builder $q) => $q->where('site_id', $user->site_id));
    }

    /** Penilaian penuh terakhir yang sudah terbit di satu site. */
    public static function penuhTerakhir(int $siteId, ?int $kecuali = null): ?self
    {
        return self::query()->where(['site_id' => $siteId, 'jenis' => JenisPeriode::Penuh, 'status' => StatusPeriode::Terbit])
            ->when($kecuali, fn (Builder $q) => $q->whereKeyNot($kecuali))->orderByDesc('selesai')->first();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['mulai' => 'date', 'selesai' => 'date', 'jenis' => JenisPeriode::class, 'status' => StatusPeriode::class];
    }
}
