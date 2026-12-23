<?php

namespace App\Policies;

use App\Models\Department;
use App\Models\Position;
use App\Models\Site;
use App\Models\User;

/** Site, departemen, dan jabatan: diubah admin pusat, dilihat admin site. */
abstract class DataMasterPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->admin();
    }

    public function view(User $user, Site|Department|Position $data): bool
    {
        return $user->adminPusat() || ($user->admin() && (! $data instanceof Site || $data->id === $user->site_id));
    }

    public function create(User $user): bool
    {
        return $user->adminPusat();
    }

    public function update(User $user, Site|Department|Position $data): bool
    {
        return $user->adminPusat();
    }

    public function delete(User $user, Site|Department|Position $data): bool
    {
        return $user->adminPusat() && ! $data->dipakai();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
