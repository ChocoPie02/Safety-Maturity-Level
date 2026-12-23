<?php

namespace App\Policies;

use App\Models\Module;
use App\Models\User;

/** Modul tidak bisa dihapus, hanya dinonaktifkan. */
class ModulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->adminPusat();
    }

    public function create(User $user): bool
    {
        return $user->adminPusat();
    }

    public function update(User $user, Module $modul): bool
    {
        return $user->adminPusat();
    }

    public function delete(User $user, Module $modul): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
