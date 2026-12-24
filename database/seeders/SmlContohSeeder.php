<?php

namespace Database\Seeders;

use App\Kuesioner\PenerimaJawaban;
use App\Kuesioner\Susunan;
use App\Models\AssessmentPeriod;
use App\Models\Employee;
use App\Models\Indicator;
use App\Models\Kuesioner;
use App\Models\Position;
use App\Models\Site;
use App\Penilaian\AlurPeriode;
use App\Skor\DataContoh;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Satu periode SML karangan yang sedang dibuka di Site Contoh A. */
class SmlContohSeeder extends Seeder
{
    private const KELOMPOK = ['Foreman' => 'pengawas', 'Supervisor' => 'pengawas', 'Kepala Departemen' => 'management', 'PJO' => 'management'];

    public function run(): void
    {
        if (AssessmentPeriod::query()->exists()) {
            return;
        }
        $k = Kuesioner::query()->whereRelation('module', 'slug', 'sml')->firstOrFail();
        if (! ($k->isiBagian('jabatan')['jabatan'] ?? [])) {
            $k->tulisBagian('jabatan', [...$k->isiBagian('jabatan') ?? [], 'jabatan' => Position::query()->orderBy('id')->get()->map(fn (Position $p) => [
                'kunci' => "j{$p->id}", 'nama' => $p->name, 'kelompok' => self::KELOMPOK[$p->name] ?? 'pekerja', 'position_ids' => [$p->id],
            ])->all()]);
        }

        $p = $this->periode($k, Site::query()->where('name', 'Site Contoh A')->firstOrFail(), 'SML 2026', 0);
        AlurPeriode::buka($p);
        $this->kuesioner($p, 11);
    }

    private function periode(Kuesioner $k, Site $site, string $nama, int $tahunLalu): AssessmentPeriod
    {
        $p = AssessmentPeriod::query()->create([
            'site_id' => $site->id, 'form_id' => $k->id, 'nama' => $nama, 'mulai' => today()->subYears($tahunLalu)->subDays(14), 'selesai' => today()->subYears($tahunLalu)->addDays(16),
        ]);
        $p->indikator()->sync(Indicator::query()->pluck('id'));
        $p->tim()->createMany([
            ['nama' => 'Ketua Contoh', 'peran' => 'ketua'], ['nama' => 'Auditor Contoh', 'peran' => 'auditor', 'no_registrasi' => 'CONTOH-001'],
            ['nama' => 'Wakil Pekerja Contoh', 'peran' => 'perwakilan_pekerja'],
        ]);
        $p->siapkanSampel();

        return $p;
    }

    private function kuesioner(AssessmentPeriod $p, int $jumlah): void
    {
        $link = $p->links()->firstOrFail();
        $susunan = new Susunan($p->kuesioner, $link);
        foreach (Employee::query()->where('site_id', $p->site_id)->orderBy('id')->limit($jumlah)->get() as $orang) {
            $kelompok = $susunan->jabatanUntuk($orang)['kelompok'] ?? null;
            $jawab = [];
            foreach ($susunan->yangMuncul($kelompok, []) as $q) {
                $jawab[$q->kunci()] = (string) DataContoh::karang("{$q->kunci()}/{$orang->employee_no}", 'KS');
            }
            $umum = array_map(fn (array $u) => $u['pilihan'][$orang->id % count($u['pilihan'])], array_column($susunan->umum, null, 'kunci'));
            app(PenerimaJawaban::class)->terima($link, ['kirim' => (string) Str::uuid(), 'id' => $orang->employee_no, 'nama' => $orang->name, 'umum' => $umum, 'jawab' => $jawab, 'detik' => 240]);
        }
    }
}
