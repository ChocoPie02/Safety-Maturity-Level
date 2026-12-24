<?php

namespace Database\Seeders;

use App\Enums\Peran;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/** Data yang selalu diperlukan aplikasi. Aman dijalankan berulang kali. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Peran::cases() as $peran) {
            Role::findOrCreate($peran->value);
        }
        $this->call([SmlMasterSeeder::class, AturanOtomatisSeeder::class, KuesionerSmlSeeder::class]);
    }
}
