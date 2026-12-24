<?php

namespace App\Http\Controllers;

use App\Enums\Metode;
use App\Models\MeasurementItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Daftar item dan rubrik untuk dibaca assessor dan pembaca dashboard SML. */
class StandarController extends Controller
{
    public function __invoke(Request $request): View
    {
        Gate::authorize('viewAny', MeasurementItem::class);
        [$cari, $metode] = array_map(fn (mixed $x): string => is_string($x) ? mb_substr(trim($x), 0, 100) : '', [$request->query('cari'), $request->query('metode')]);
        $metode = Metode::tryFrom($metode);

        $item = MeasurementItem::query()->with(['parameter', 'methods'])->where('is_active', true)->cari($cari)
            ->when($metode, fn ($q) => $q->whereRelation('methods', 'metode', $metode))
            ->orderBy('sort')->paginate(20)->withQueryString();

        return view('standar.daftar', ['item' => $item, 'cari' => $cari, 'metode' => $metode]);
    }
}
