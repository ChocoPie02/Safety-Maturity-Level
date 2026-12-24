<?php

namespace App\Models;

use App\Enums\KeadaanLink;
use App\Enums\StatusPeriode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $buka_pada
 * @property Carbon|null $tutup_pada
 * @property int|null $period_id
 * @property list<string>|null $kelompok kelompok yang boleh memakai link ini; null berarti semua
 * @property-read AssessmentPeriod|null $periode
 */
#[Fillable(['form_id', 'period_id', 'site_id', 'department_id', 'kelompok', 'batas', 'buka_pada', 'tutup_pada', 'is_active'])]
class ShareLink extends Model
{
    /** Tanpa huruf dan angka yang mirip, karena link kadang diketik dari kertas. */
    private const HURUF = 'abcdefghjkmnpqrstuvwxyz23456789';

    /** @var array<string, mixed> */
    protected $attributes = ['is_active' => true, 'terpakai' => 0];

    protected static function booted(): void
    {
        static::creating(function (ShareLink $l): void {
            $l->token = implode('', array_map(fn () => self::HURUF[random_int(0, strlen(self::HURUF) - 1)], range(1, 14)));
        });
        static::deleting(fn (ShareLink $l) => $l->terpakai > 0 ? false : null);
    }

    /** @return BelongsTo<Kuesioner, $this> */
    public function kuesioner(): BelongsTo
    {
        return $this->belongsTo(Kuesioner::class, 'form_id');
    }

    /** @return BelongsTo<AssessmentPeriod, $this> */
    public function periode(): BelongsTo
    {
        return $this->belongsTo(AssessmentPeriod::class, 'period_id');
    }

    /** @return BelongsTo<Site, $this> */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function keadaan(): KeadaanLink
    {
        return match (true) {
            ! $this->is_active, ! $this->kuesioner?->is_active, ! $this->kuesioner->module->is_active, ! $this->site->is_active,
            $this->tutup_pada?->isPast(), in_array($this->periode?->status, [StatusPeriode::Ditutup, StatusPeriode::Terbit], true) => KeadaanLink::Ditutup,
            $this->batas !== null && $this->terpakai >= $this->batas => KeadaanLink::Penuh,
            $this->buka_pada?->isFuture(), $this->periode?->status === StatusPeriode::Draf => KeadaanLink::BelumDibuka,
            default => KeadaanLink::Terbuka,
        };
    }

    public function tempat(): string
    {
        $kelompok = $this->kelompok ? implode(' dan ', array_intersect_key($this->kuesioner?->kelompok() ?? [], array_flip($this->kelompok))) : null;

        return implode(', ', array_filter([$this->site->name, $this->department?->name, $kelompok]));
    }

    public function alamat(): string
    {
        return route('isi', $this->token);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['buka_pada' => 'datetime', 'tutup_pada' => 'datetime', 'is_active' => 'boolean', 'kelompok' => 'array', 'batas' => 'integer', 'terpakai' => 'integer'];
    }
}
