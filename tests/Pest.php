<?php

use App\Enums\Peran;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->beforeEach(fn () => $this->seed(DatabaseSeeder::class))->in('Feature');

/** @param array<string, mixed> $isi */
function akun(Peran $peran, ?Site $site = null, array $isi = []): User
{
    return User::factory()->create(['site_id' => $site?->id, ...$isi])->assignRole($peran->value);
}
