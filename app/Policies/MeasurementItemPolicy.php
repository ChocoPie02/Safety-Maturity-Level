<?php

namespace App\Policies;

use App\Enums\IzinModul;
use App\Enums\Peran;
use App\Models\MeasurementItem;
use App\Models\Module;
use App\Models\User;

/** Standar SML diubah admin pusat. Item tidak ditambah atau dihapus dari layar, karena menentukan bobot. */
class MeasurementItemPolicy
{
    public function viewAny(User $user): bool
    {
        $sml = Module::query()->firstWhere('slug', 'sml');

        return $user->admin() || $user->peran() === Peran::Assessor || ($sml && $user->bisaModul($sml, IzinModul::LihatDashboard));
    }

    public function view(User $user, MeasurementItem $item): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, MeasurementItem $item): bool
    {
        return $user->adminPusat();
    }

    public function delete(User $user, MeasurementItem $item): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
