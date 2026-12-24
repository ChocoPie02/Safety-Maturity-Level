<?php

namespace App\Penilaian;

use App\Models\AssessmentPeriod;
use App\Models\Site;
use App\Models\SiteTrigger;
use App\Models\User;

/** Site yang perlu dinilai lagi: penilaian penuhnya hampir tiga tahun, atau ada pemicu yang belum ditindaklanjuti. */
final class JadwalUlang
{
    private const TAHUN = 3;

    private const INGATKAN_BULAN = 6;

    /** @return list<array{site: string, alasan: list<string>, mendesak: bool}> */
    public static function untuk(User $user): array
    {
        $hasil = [];
        foreach (Site::query()->where('is_active', true)->when(! $user->adminPusat(), fn ($q) => $q->whereKey($user->site_id))->orderBy('name')->get() as $site) {
            $alasan = [];
            $batas = AssessmentPeriod::penuhTerakhir($site->id)?->selesai->copy()->addYears(self::TAHUN);
            $terakhir = AssessmentPeriod::query()->where('site_id', $site->id)->max('mulai');
            if ($batas && $batas->copy()->subMonths(self::INGATKAN_BULAN)->isPast()) {
                $alasan[] = $batas->isPast() ? 'Penilaian penuh sudah lewat tiga tahun sejak '.$batas->translatedFormat('j F Y') : 'Penilaian penuh berikutnya paling lambat '.$batas->translatedFormat('j F Y');
            }
            // Pemicu dianggap ditindaklanjuti begitu ada periode yang dimulai setelahnya.
            foreach (SiteTrigger::query()->where('site_id', $site->id)->when($terakhir, fn ($q) => $q->where('tanggal', '>', $terakhir))->orderBy('tanggal')->get() as $t) {
                $alasan[] = "{$t->jenis->getLabel()}, {$t->tanggal->translatedFormat('j F Y')}";
            }
            if ($alasan) {
                $hasil[] = ['site' => $site->name, 'alasan' => $alasan, 'mendesak' => $batas?->isPast() ?? false];
            }
        }

        return $hasil;
    }
}
