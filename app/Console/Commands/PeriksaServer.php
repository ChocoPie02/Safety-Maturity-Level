<?php

namespace App\Console\Commands;

use App\Models\Site;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

#[Signature('aplikasi:periksa')]
#[Description('Memeriksa pengaturan server sebelum aplikasi dipakai')]
class PeriksaServer extends Command
{
    public function handle(): int
    {
        $gagal = 0;
        foreach ($this->daftar() as $nama => $periksa) {
            try {
                $hasil = $periksa();
            } catch (Throwable $e) {
                $hasil = Str::limit($e->getMessage(), 160);
            }
            $gagal += $hasil === true ? 0 : 1;
            $this->line($hasil === true ? "<info>  baik  </info> $nama" : "<error> periksa </error> $nama: $hasil");
        }
        $this->newLine();
        $gagal ? $this->warn("$gagal hal perlu diperiksa.") : $this->info('Semua pengaturan sudah sesuai.');

        return $gagal ? self::FAILURE : self::SUCCESS;
    }

    /** @return array<string, callable(): (true|string)> */
    private function daftar(): array
    {
        return [
            'APP_ENV adalah production' => fn () => app()->isProduction() ?: 'isinya '.app()->environment(),
            'APP_DEBUG mati' => fn () => ! config('app.debug') ?: 'masih menyala, rincian kesalahan bisa dilihat orang lain',
            'APP_URL memakai https' => fn () => str_starts_with((string) config('app.url'), 'https://') ?: 'isinya '.config('app.url'),
            'Cookie login hanya lewat https' => fn () => config('session.secure') === true ?: 'isi SESSION_SECURE_COOKIE=true',
            'Database bisa dibuka' => fn () => (bool) DB::selectOne('select 1 as x') ?: 'tidak menjawab',
            'Semua tabel sudah terpasang' => fn () => $this->callSilently('migrate:status', ['--pending' => 1]) === 0 ?: 'jalankan php artisan migrate --force',
            'Penyimpanan bukti bisa ditulis' => fn () => (Storage::disk('local')->put('periksa.txt', 'x') && Storage::disk('local')->delete('periksa.txt')) ?: 'periksa pemilik folder storage',
            'Penyimpanan logo terhubung' => fn () => is_link(public_path('storage')) ?: 'jalankan php artisan storage:link',
            'Tampilan sudah dibangun' => fn () => is_file(public_path('build/manifest.json')) ?: 'paketnya tidak lengkap',
            'Ada akun super admin' => fn () => User::query()->get()->contains(fn (User $u) => $u->is_active && $u->adminPusat()) ?: 'jalankan php artisan akun:pusat',
            'Tidak ada data contoh' => fn () => ! (User::query()->where('email', 'like', '%@contoh.test')->exists() || Site::query()->where('name', 'like', 'Site Contoh %')->exists()) ?: 'hapus akun dan site contoh',
        ];
    }
}
