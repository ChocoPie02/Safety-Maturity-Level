<?php

namespace App\Console\Commands;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Signature('akun:pusat {email} {nama}')]
#[Description('Membuat akun super admin, atau mengganti kata sandi super admin yang sudah ada')]
class AkunPusat extends Command
{
    public function handle(): int
    {
        // Kata sandi ditanyakan, bukan ditulis di perintah, supaya tidak tersimpan di riwayat terminal.
        $sandi = (string) $this->secret('Kata sandi baru, paling sedikit 12 karakter');
        $isi = ['email' => mb_strtolower((string) $this->argument('email')), 'name' => $this->argument('nama'), 'password' => $sandi, 'ulang' => (string) $this->secret('Ulangi kata sandinya')];
        $periksa = Validator::make($isi, ['email' => ['required', 'email', 'max:255'], 'name' => ['required', 'max:255'], 'password' => ['required', 'same:ulang', Password::min(12)]], ['password.same' => 'Kedua kata sandi tidak sama.']);
        if ($periksa->fails()) {
            foreach ($periksa->errors()->all() as $e) {
                $this->error($e);
            }

            return self::FAILURE;
        }
        $lama = User::query()->firstWhere('email', $isi['email']);
        if ($lama && ! $lama->adminPusat()) {
            $this->error('Email ini sudah dipakai akun dengan peran lain. Pakai email lain, atau ubah perannya di halaman Pengguna.');

            return self::FAILURE;
        }
        User::query()->updateOrCreate(['email' => $isi['email']], ['name' => $isi['name'], 'password' => $sandi, 'is_active' => true])->syncRoles([Peran::SuperAdmin->value]);
        $this->info($lama ? 'Kata sandi diganti.' : 'Akun super admin dibuat. Login di '.url('/masuk'));

        return self::SUCCESS;
    }
}
