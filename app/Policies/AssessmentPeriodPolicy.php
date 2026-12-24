<?php

namespace App\Policies;

use App\Enums\IzinModul;
use App\Enums\Peran;
use App\Enums\StatusPeriode;
use App\Models\AssessmentPeriod;
use App\Models\Module;
use App\Models\User;

/** Periode dikelola admin dengan izin kelola di modul SML. Admin site hanya untuk sitenya. */
class AssessmentPeriodPolicy
{
    public function viewAny(User $user): bool
    {
        $sml = Module::query()->firstWhere('slug', 'sml');

        return $user->admin() && $sml && $user->bisaModul($sml, IzinModul::KelolaKuesioner);
    }

    public function view(User $user, AssessmentPeriod $p): bool
    {
        return $this->viewAny($user) && ($user->adminPusat() || $user->site_id === $p->site_id);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, AssessmentPeriod $p): bool
    {
        return $this->view($user, $p);
    }

    /** Membaca isian assessor. Pembaca dashboard hanya melihat hasil yang sudah terbit. */
    public function lihatIsian(User $user, AssessmentPeriod $p): bool
    {
        return $user->peran() !== Peran::Viewer && AssessmentPeriod::query()->untuk($user)->whereKey($p->id)->exists();
    }

    /** Pembaca dashboard hanya melihat hasil yang sudah terbit. Admin dan assessor juga melihat hasil sementara. */
    public function lihatHasil(User $user, AssessmentPeriod $p): bool
    {
        return $p->status !== StatusPeriode::Draf && AssessmentPeriod::query()->untuk($user)->whereKey($p->id)->exists()
            && ($p->status === StatusPeriode::Terbit || $user->peran() !== Peran::Viewer);
    }

    /** Skor per item dan daftar bukti. */
    public function unduhRekap(User $user, AssessmentPeriod $p): bool
    {
        $sml = Module::query()->firstWhere('slug', 'sml');

        return $this->lihatHasil($user, $p) && $sml && $user->bisaModul($sml, IzinModul::EksporData);
    }

    public function terbitkan(User $user, AssessmentPeriod $p): bool
    {
        return $this->update($user, $p);
    }

    /** Membatalkan publikasi. */
    public function tarik(User $user, AssessmentPeriod $p): bool
    {
        return $user->adminPusat() && $this->view($user, $p);
    }

    /** Mengisi penilaian: assessor dan admin, selama periodenya dibuka. */
    public function isi(User $user, AssessmentPeriod $p): bool
    {
        return $p->terbuka() && $this->lihatIsian($user, $p);
    }

    /** Membuka lagi periode yang sudah ditutup. */
    public function bukaLagi(User $user, AssessmentPeriod $p): bool
    {
        return $user->adminPusat() && $this->view($user, $p);
    }

    /** Hanya draf yang belum pernah menerima isian. */
    public function delete(User $user, AssessmentPeriod $p): bool
    {
        return $this->update($user, $p) && $p->status === StatusPeriode::Draf && ! $p->links()->exists();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
