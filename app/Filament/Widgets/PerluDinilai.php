<?php

namespace App\Filament\Widgets;

use App\Models\AssessmentPeriod;
use App\Penilaian\JadwalUlang;
use Filament\Widgets\Widget;

class PerluDinilai extends Widget
{
    protected string $view = 'filament.perlu-dinilai';

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user?->can('viewAny', AssessmentPeriod::class) && JadwalUlang::untuk($user) !== [];
    }

    /** @return array{site: list<array{site: string, alasan: list<string>, mendesak: bool}>} */
    protected function getViewData(): array
    {
        return ['site' => auth()->user() ? JadwalUlang::untuk(auth()->user()) : []];
    }
}
