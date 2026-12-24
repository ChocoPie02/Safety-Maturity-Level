<?php

namespace Database\Seeders;

use App\Models\Indicator;
use App\Models\ItemMethod;
use App\Models\MasterChange;
use App\Models\MeasurementItem;
use App\Models\Module;
use App\Models\Parameter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Standar penilaian SML dari database/data/sml.json. Hanya menambah yang belum ada,
 * jadi perubahan admin tidak tertimpa saat dijalankan lagi.
 */
class SmlMasterSeeder extends Seeder
{
    public function run(): void
    {
        Module::query()->firstOrCreate(['slug' => 'sml'], ['name' => 'Safety Maturity Level']);

        /** @var array{indikator: list<array<string, mixed>>, parameter: list<array<string, mixed>>, item: list<array<string, mixed>>, perbaikan: list<array<string, string>>, tinjau: list<array<string, string|null>>} $data */
        $data = json_decode((string) file_get_contents(database_path('data/sml.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data): void {
            Indicator::query()->insertOrIgnore($this->baris($data['indikator'], fn (array $i) => ['code' => $i['kode'], 'name' => $i['nama'], 'weight' => $i['bobot']]));
            $indikator = Indicator::query()->pluck('id', 'code');

            Parameter::query()->insertOrIgnore($this->baris($data['parameter'], fn (array $p) => [
                'code' => $p['kode'], 'name' => $p['nama'], 'weight' => $p['bobot'], 'indicator_id' => $indikator[explode('.', $p['kode'])[0]],
                'contoh_program' => $p['program'], 'sasaran_program' => $p['sasaran'],
            ]));
            $parameter = Parameter::query()->pluck('id', 'code');

            $ada = MeasurementItem::query()->pluck('id', 'code');
            $baru = array_filter($data['item'], fn (array $i) => ! isset($ada[$i['kode']]));
            if (! $baru) {
                return;
            }

            $catatan = collect($data['tinjau'])->keyBy(fn (array $t) => $t['kode'].'/'.$t['metode']);
            $waktu = ['created_at' => now(), 'updated_at' => now()];
            MeasurementItem::query()->insert(array_values($this->baris($baru, fn (array $i) => [
                'code' => $i['kode'], 'name' => $i['nama'], 'parameter_id' => $parameter[implode('.', array_slice(explode('.', $i['kode']), 0, 2))],
                ...array_combine(array_map(fn (int $n) => "rubrik_$n", range(1, 5)), $i['rubrik']),
                'dokumen' => implode("\n", $i['dokumen']) ?: null, 'perlu_ditinjau' => $catatan[$i['kode'].'/']['catatan'] ?? null, ...$waktu,
            ])));
            $item = MeasurementItem::query()->pluck('id', 'code');

            ItemMethod::query()->insert(collect($baru)->flatMap(fn (array $i) => array_map(fn (array $b) => [
                'measurement_item_id' => $item[$i['kode']], 'metode' => $b['metode'], 'kelompok' => $b['kelompok'], 'urutan' => $b['urutan'], 'pertanyaan' => $b['pertanyaan'],
                'perlu_ditinjau' => $catatan[$i['kode'].'/'.$b['metode']]['catatan'] ?? null, 'usulan' => $catatan[$i['kode'].'/'.$b['metode']]['usulan'] ?? null, ...$waktu,
            ], $i['butir']))->all());

            foreach ($data['perbaikan'] as $p) {
                if (! in_array($p['kode'], array_column($baru, 'kode'), true)) {
                    continue;
                }
                $butir = str_starts_with($p['kolom'], 'rubrik') ? null : ItemMethod::query()->where('measurement_item_id', $item[$p['kode']])->where('metode', $p['kolom'])->firstOrFail();
                $sasaran = $butir ?? MeasurementItem::query()->findOrFail($item[$p['kode']]);
                MasterChange::query()->create([
                    'data_type' => $sasaran->getMorphClass(), 'data_id' => $sasaran->id, 'judul' => $sasaran->judulPerubahan(),
                    'kolom' => $butir ? 'pertanyaan' : $p['kolom'], 'lama' => $p['lama'], 'baru' => $p['baru'], 'catatan' => $p['catatan'],
                ]);
            }
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $sumber
     * @param  callable(array<string, mixed>): array<string, mixed>  $ubah
     * @return array<int, array<string, mixed>>
     */
    private function baris(array $sumber, callable $ubah): array
    {
        return array_map(fn (array $x, int $n) => [...$ubah($x), 'sort' => $n + 1], $sumber, array_keys($sumber));
    }
}
