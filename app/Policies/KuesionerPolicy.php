<?php

namespace App\Policies;

use App\Enums\IzinModul;
use App\Models\Kuesioner;
use App\Models\Module;
use App\Models\User;

/** Kuesioner semua site disusun admin pusat. Admin site menyusun kuesioner sitenya sendiri. */
class KuesionerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->admin() && Module::query()->get()->contains(fn (Module $m) => $user->bisaModul($m, IzinModul::KelolaKuesioner));
    }

    /** Melihat berarti boleh membuat link dan membaca jawaban untuk sitenya. */
    public function view(User $user, Kuesioner $k): bool
    {
        return $user->admin() && $user->bisaModul($k->module, IzinModul::KelolaKuesioner)
            && ($user->adminPusat() || $k->site_id === null || $k->site_id === $user->site_id);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Kuesioner $k): bool
    {
        return $this->view($user, $k) && ($user->adminPusat() || $k->site_id !== null);
    }

    public function delete(User $user, Kuesioner $k): bool
    {
        return $this->update($user, $k) && ! $k->responses()->withTrashed()->exists() && ! $k->links()->exists() && ! $k->periode()->exists();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function ekspor(User $user, Kuesioner $k): bool
    {
        return $this->view($user, $k) && $user->bisaModul($k->module, IzinModul::EksporData);
    }
}
