<?php

namespace Database\Seeders;

use App\Builder\DaftarBagian;
use App\Enums\JenisPertanyaan;
use App\Enums\KelompokSasaran;
use App\Enums\Metode;
use App\Models\ItemMethod;
use App\Models\Kuesioner;
use App\Models\Module;
use Illuminate\Database\Seeder;

/** Kuesioner persepsi SML: 17 pernyataan untuk Pengawas dan Management, 13 untuk Pekerja. */
class KuesionerSmlSeeder extends Seeder
{
    private const BAGIAN = [
        'Pengawas' => [KelompokSasaran::Pengawas, ['pengawas', 'management']],
        'Non Pengawas' => [KelompokSasaran::Pekerja, ['pekerja']],
    ];

    public function run(): void
    {
        $modul = Module::query()->where('slug', 'sml')->firstOrFail();
        if (Kuesioner::query()->withTrashed()->where('module_id', $modul->id)->exists()) {
            return;
        }

        $k = Kuesioner::buat([
            'module_id' => $modul->id, 'name' => 'Kuesioner persepsi SML',
            'description' => 'Kuesioner ini menilai budaya keselamatan di tempat kerja, bukan menilai Anda. Tidak ada jawaban benar atau salah. Perlu sekitar 5 menit.',
        ]);
        $responden = DaftarBagian::ambil('responden')->bawaan();
        $k->tulisBagian('responden', ['kenal' => 'id', 'umum' => array_map(fn (array $u) => [...$u, 'aktif' => true], $responden['umum'])]);
        $k->pasang('jabatan');
        $k->pasang('sampling');

        $k->sections()->delete();
        $urutan = 0;
        foreach (self::BAGIAN as $nama => [$sasaran, $kelompok]) {
            $bagian = $k->sections()->create(['name' => $nama, 'ordering' => ++$urutan, 'options' => ['kelompok' => $kelompok]]);
            $butir = ItemMethod::query()->where(['metode' => Metode::Kuesioner, 'kelompok' => $sasaran])->orderBy('urutan')->get();
            foreach ($butir as $b) {
                $bagian->fields()->create(['name' => $b->pertanyaan, 'type' => JenisPertanyaan::Skala->value, 'ordering' => $b->urutan, 'options' => ['butir' => $b->id]]);
            }
        }
    }
}
