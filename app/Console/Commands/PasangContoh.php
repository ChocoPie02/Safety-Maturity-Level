<?php

namespace App\Console\Commands;

use App\Enums\IzinModul;
use App\Enums\Peran;
use App\Models\Module;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\ContohSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\KuesionerContohSeeder;
use Database\Seeders\SmlContohSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('contoh:pasang {--sandi= : Kata sandi untuk semua akun contoh; bawaannya acak}')]
#[Description('Mengisi data karangan dan membuat satu akun contoh untuk tiap peran')]
class PasangContoh extends Command
{
    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Perintah ini hanya untuk uji coba, bukan untuk server produksi.');

            return self::FAILURE;
        }

        $this->callSilently('db:seed', ['--class' => DatabaseSeeder::class]);
        $this->callSilently('db:seed', ['--class' => ContohSeeder::class]);
        $this->callSilently('db:seed', ['--class' => KuesionerContohSeeder::class]);
        $this->callSilently('db:seed', ['--class' => SmlContohSeeder::class]);

        $site = Site::query()->where('name', 'Site Contoh A')->firstOrFail();
        $sml = Module::query()->where('slug', 'sml')->firstOrFail();
        $baris = [];

        foreach (Peran::cases() as $peran) {
            $sandi = $this->option('sandi') ?: Str::password(14, symbols: false);
            $email = str_replace('_', '-', $peran->value).'@contoh.test';
            $akun = User::query()->updateOrCreate(['email' => $email], [
                'name' => $peran->getLabel().' Contoh', 'password' => $sandi, 'is_active' => true,
                'site_id' => $peran === Peran::SuperAdmin ? null : $site->id,
            ]);
            $akun->syncRoles([$peran->value]);
            $akun->syncPermissions($peran === Peran::SuperAdmin ? [] : array_map(
                fn (IzinModul $i) => $i->untuk($sml),
                $peran === Peran::SiteAdmin ? IzinModul::cases() : [IzinModul::LihatDashboard],
            ));
            $baris[] = [$peran->getLabel(), $email, $sandi];
        }

        $this->info('Akun contoh siap. Kata sandi ini hanya tampil di sini; jalankan perintah ini lagi untuk menggantinya.');
        $this->table(['Peran', 'Email', 'Kata sandi'], $baris);

        return self::SUCCESS;
    }
}
