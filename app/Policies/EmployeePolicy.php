<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\User;

/** Admin site hanya mengelola karyawan di site-nya. Karyawan tidak dihapus, hanya dinonaktifkan. */
class EmployeePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->admin();
    }

    public function create(User $user): bool
    {
        return $user->admin();
    }

    public function update(User $user, Employee $karyawan): bool
    {
        return $user->adminPusat() || ($user->admin() && $karyawan->site_id === $user->site_id);
    }

    public function delete(User $user, Employee $karyawan): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
