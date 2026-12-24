<?php

use App\Enums\IzinModul;
use App\Enums\JenisPeriode;
use App\Enums\Peran;
use App\Models\AssessmentPeriod;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Indicator;
use App\Models\Kuesioner;
use App\Models\Module;
use App\Models\Position;
use App\Models\Site;
use App\Models\User;
use App\Penilaian\AlurPeriode;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->beforeEach(fn () => $this->seed(DatabaseSeeder::class))->in('Feature');

/** @param array<string, mixed> $isi */
function akun(Peran $peran, ?Site $site = null, array $isi = []): User
{
    return User::factory()->create(['site_id' => $site?->id, ...$isi])->assignRole($peran->value);
}

/** Kuesioner SML bawaan dengan empat jabatan yang sudah dipasangkan. */
function kuesionerSml(): Kuesioner
{
    $k = Kuesioner::query()->whereRelation('module', 'slug', 'sml')->firstOrFail();
    $jabatan = [];
    foreach (['Operator' => 'pekerja', 'Mekanik' => 'pekerja', 'Foreman' => 'pengawas', 'PJO' => 'management'] as $nama => $kelompok) {
        $jabatan[] = ['kunci' => strtolower($nama), 'nama' => $nama, 'kelompok' => $kelompok, 'position_ids' => [Position::query()->firstOrCreate(['name' => $nama])->id]];
    }
    $k->tulisBagian('jabatan', [...$k->isiBagian('jabatan'), 'jabatan' => $jabatan]);

    return $k;
}

function karyawan(Site $site, string $jabatan, int $jumlah, string $awalan): void
{
    $dep = Department::query()->firstOrCreate(['name' => 'Produksi']);
    foreach (range(1, $jumlah) as $n) {
        Employee::query()->create(['employee_no' => "$awalan$n", 'name' => "Orang $awalan $n", 'site_id' => $site->id, 'department_id' => $dep->id, 'position_id' => Position::query()->firstOrCreate(['name' => $jabatan])->id]);
    }
}

/**
 * Periode yang syaratnya sudah lengkap.
 *
 * @param  list<string>|null  $indikator
 */
function periodeSml(Site $site, ?array $indikator = null, bool $buka = true): AssessmentPeriod
{
    $p = AssessmentPeriod::query()->create([
        'site_id' => $site->id, 'form_id' => kuesionerSml()->id, 'nama' => 'SML uji', 'mulai' => today(), 'selesai' => today()->addMonth(),
        'jenis' => $indikator ? JenisPeriode::Sebagian : JenisPeriode::Penuh,
    ]);
    $p->indikator()->sync(Indicator::query()->when($indikator, fn ($q) => $q->whereIn('code', $indikator))->pluck('id'));
    $p->tim()->createMany([['nama' => 'Auditor Uji', 'peran' => 'auditor', 'no_registrasi' => 'REG-1'], ['nama' => 'Pekerja Uji', 'peran' => 'perwakilan_pekerja']]);
    $p->siapkanSampel();
    if ($buka) {
        AlurPeriode::buka($p);
    }

    return $p;
}

/** Izin melihat dashboard SML, yang diperlukan assessor dan pembaca dashboard. */
function izinSml(): Permission
{
    return Permission::findOrCreate(IzinModul::LihatDashboard->untuk(Module::query()->where('slug', 'sml')->firstOrFail()));
}
