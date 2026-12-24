<?php

namespace Database\Seeders;

use App\Enums\Metode;
use App\Kuesioner\PenerimaJawaban;
use App\Kuesioner\Susunan;
use App\Models\AssessmentPeriod;
use App\Models\Document;
use App\Models\Employee;
use App\Models\EvidenceLink;
use App\Models\Indicator;
use App\Models\ItemMethod;
use App\Models\Kuesioner;
use App\Models\Position;
use App\Models\Site;
use App\Models\User;
use App\Penilaian\AlurPeriode;
use App\Penilaian\Isian;
use App\Penilaian\Publikasi;
use App\Skor\DataContoh;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Penilaian SML karangan: Site Contoh A sedang dinilai, Site Contoh B sudah terbit dua kali. */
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

        [$a, $b] = array_map(fn (string $n) => Site::query()->where('name', "Site Contoh $n")->firstOrFail(), ['A', 'B']);
        $this->lengkap($this->periode($k, $a, 'SML 2025', 1), -1);
        $this->lengkap($this->periode($k, $b, 'SML 2025', 1), -1);
        $this->lengkap($this->periode($k, $b, 'SML 2026', 0), 0);

        $p = $this->periode($k, $a, 'SML 2026', 0);
        AlurPeriode::buka($p);
        $this->kuesioner($p, 11);
    }

    /** Mengisi semua butir dengan skor karangan, lalu mempublikasikannya. */
    private function lengkap(AssessmentPeriod $p, int $geser): void
    {
        $user = User::query()->firstOrCreate(['email' => 'penilai@contoh.test'], ['name' => 'Penilai Contoh', 'password' => Str::random(40), 'is_active' => false]);
        AlurPeriode::buka($p);
        $this->kuesioner($p, 15);
        $dokumen = Document::query()->create(['site_id' => $p->site_id, 'judul' => "Berkas bukti {$p->nama} (contoh)", 'url' => 'https://contoh.test/bukti', 'tanggal' => $p->mulai]);
        foreach ($p->butir()->with('item.aturan')->where('metode', '!=', Metode::Kuesioner)->get()->groupBy(fn (ItemMethod $b) => "{$b->metode->value}/{$b->kelompok->value}") as $butir) {
            $m = $butir->firstOrFail()->metode;
            $bersama = in_array($m, Isian::BERSAMA, true);
            $s = $p->isian()->create([
                'metode' => $m, 'kelompok' => $butir->firstOrFail()->kelompok, 'user_id' => $user->id, 'tanggal' => $p->mulai, 'kunci_bersama' => $bersama ? "{$p->id}-{$m->value}" : null,
                'lokasi' => in_array($m, [Metode::Observasi, Metode::Pengujian], true) ? 'Workshop' : null, 'pekerjaan' => $m === Metode::Pengujian ? 'Penggantian ban (contoh)' : null, 'dikirim_pada' => $bersama ? null : now(),
            ]);
            $s->skor()->insert($butir->map(function (ItemMethod $b) use ($s, $p, $geser, $user): array {
                $na = str_starts_with($b->item->code, '4.9.');
                $skor = max(1, min(5, DataContoh::karang("{$p->site_id}/{$b->id}", $b->metode->value) + ($b->id % 3 ? $geser : 0)));

                return ['session_id' => $s->id, 'item_method_id' => $b->id, 'skor' => $na ? null : $skor, 'na' => $na, 'catatan' => $na ? 'Tidak ada perusahaan jasa pertambangan (contoh).' : 'Catatan karangan untuk contoh.',
                    'alasan_ganti' => $b->item->aturan && ! $na ? 'Skor karangan untuk contoh.' : null, 'sah' => true, 'versi' => 1, 'user_id' => $user->id, 'created_at' => now(), 'updated_at' => now()];
            })->all());
            if ($bersama) {
                EvidenceLink::query()->insert($s->skor()->where('skor', '>=', 4)->pluck('id')->map(fn (int $id) => ['score_id' => $id, 'document_id' => $dokumen->id])->all());
            }
        }
        AlurPeriode::tutup($p);
        Publikasi::terbitkan($p, $user, 'Beberapa butir kuesioner management kosong karena tidak ada respondennya (contoh).');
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
