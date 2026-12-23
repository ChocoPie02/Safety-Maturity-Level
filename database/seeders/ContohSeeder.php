<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Module;
use App\Models\Position;
use App\Models\Site;
use Illuminate\Database\Seeder;

/** Data karangan untuk mencoba aplikasi. Tidak ada orang atau site sungguhan di sini. */
class ContohSeeder extends Seeder
{
    public function run(): void
    {
        $site = array_map(fn (string $n) => Site::query()->firstOrCreate(['name' => $n]), ['Site Contoh A', 'Site Contoh B', 'Site Contoh C']);
        $departemen = array_map(fn (string $n) => Department::query()->firstOrCreate(['name' => $n]), ['Produksi', 'Plant', 'HSE', 'Logistik']);
        $jabatan = array_map(fn (string $n) => Position::query()->firstOrCreate(['name' => $n]), ['Operator', 'Mekanik', 'Crew', 'Admin', 'Safety Officer', 'Foreman', 'Supervisor', 'Kepala Departemen', 'PJO']);

        foreach (['sml' => 'Safety Maturity Level', 'evaluasi-training' => 'Evaluasi training', 'safety-off-the-job' => 'Safety off the job'] as $slug => $nama) {
            Module::query()->firstOrCreate(['slug' => $slug], ['name' => $nama]);
        }

        $nama = ['Budi', 'Sari', 'Andi', 'Dewi', 'Rudi', 'Wati', 'Joko', 'Rina', 'Agus', 'Lina'];
        for ($i = 0; $i < 45; $i++) {
            Employee::query()->firstOrCreate(['employee_no' => (string) (1001 + $i)], [
                'name' => $nama[$i % 10].' Contoh'.($i < 10 ? '' : ' '.(intdiv($i, 10) + 1)),
                'position_id' => $jabatan[$i % 9]->id,
                'department_id' => $departemen[$i % 4]->id,
                'site_id' => $site[$i % 3]->id,
            ]);
        }
    }
}
