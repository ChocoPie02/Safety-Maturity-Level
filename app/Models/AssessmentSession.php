<?php

namespace App\Models;

use App\Enums\KelompokSasaran;
use App\Enums\Metode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Satu kali pengisian oleh assessor, misalnya satu FGD Pengawas.
 * Tinjauan dokumen dan analisa hanya punya satu isian bersama per periode.
 *
 * @property int $id
 * @property int $period_id
 * @property int|null $calibration_id
 * @property Metode|null $metode
 * @property KelompokSasaran $kelompok
 * @property int $user_id
 * @property string|null $kunci_bersama
 * @property Carbon $tanggal
 * @property string|null $lokasi
 * @property string|null $pekerjaan
 * @property array<string, string>|null $data_umum
 * @property Carbon|null $dikirim_pada
 * @property-read AssessmentPeriod $periode
 * @property-read Calibration|null $latihan
 * @property-read User $user
 * @property-read Collection<int, AssessmentScore> $skor
 */
#[Fillable(['period_id', 'calibration_id', 'metode', 'kelompok', 'user_id', 'kunci_bersama', 'tanggal', 'lokasi', 'pekerjaan', 'data_umum', 'dikirim_pada'])]
class AssessmentSession extends Model
{
    /** @return BelongsTo<AssessmentPeriod, $this> */
    public function periode(): BelongsTo
    {
        return $this->belongsTo(AssessmentPeriod::class, 'period_id');
    }

    /** @return BelongsTo<Calibration, $this> */
    public function latihan(): BelongsTo
    {
        return $this->belongsTo(Calibration::class, 'calibration_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<AssessmentScore, $this> */
    public function skor(): HasMany
    {
        return $this->hasMany(AssessmentScore::class, 'session_id');
    }

    public function bersama(): bool
    {
        return $this->kunci_bersama !== null;
    }

    public function terkirim(): bool
    {
        return $this->dikirim_pada !== null;
    }

    public function judul(): string
    {
        return match (true) {
            $this->calibration_id !== null => "Latihan: {$this->latihan?->nama}",
            default => $this->metode?->getLabel().($this->kelompok === KelompokSasaran::Umum ? '' : ' '.$this->kelompok->getLabel()),
        };
    }

    /** @return Builder<ItemMethod> */
    public function butir(): Builder
    {
        return $this->calibration_id !== null
            ? ItemMethod::query()->whereIn('id', $this->latihan->butir ?? [])
            : $this->periode->butir()->where(['metode' => $this->metode, 'kelompok' => $this->kelompok]);
    }

    /** Yang dibutuhkan sebelum isian boleh dikirim. */
    public function perluLokasi(): bool
    {
        return in_array($this->metode, [Metode::Observasi, Metode::Pengujian], true);
    }

    /**
     * Isian yang ikut dihitung: sudah dikirim atau dikerjakan bersama, dan bukan latihan.
     *
     * @param  Builder<self>  $q
     */
    public function scopeDihitung(Builder $q): void
    {
        $q->whereNull('calibration_id')->where(fn (Builder $q) => $q->whereNotNull('dikirim_pada')->orWhereNotNull('kunci_bersama'));
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['metode' => Metode::class, 'kelompok' => KelompokSasaran::class, 'tanggal' => 'date', 'data_umum' => 'array', 'dikirim_pada' => 'datetime'];
    }
}
