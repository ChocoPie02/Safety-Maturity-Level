<?php

namespace App\Policies;

use App\Models\User;

/** Admin site hanya mengelola akun di site-nya, dan tidak bisa menyentuh admin pusat. Akun tidak dihapus. */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->admin();
    }

    public function create(User $user): bool
    {
        return $user->admin();
    }

    public function update(User $user, User $akun): bool
    {
        return $user->adminPusat() || ($user->admin() && $akun->site_id === $user->site_id && ! $akun->adminPusat());
    }

    public function delete(User $user, User $akun): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
