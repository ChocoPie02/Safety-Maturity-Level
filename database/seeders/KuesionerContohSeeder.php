<?php

namespace Database\Seeders;

use App\Builder\DaftarBagian;
use App\Enums\JenisPertanyaan as J;
use App\Models\Kuesioner;
use App\Models\Module;
use App\Models\Position;
use App\Models\Site;
use Illuminate\Database\Seeder;

/** Dua kuesioner karangan: satu tanpa identitas, satu dengan ID dan jabatan. */
class KuesionerContohSeeder extends Seeder
{
    public function run(): void
    {
        if (Kuesioner::query()->exists()) {
            return;
        }
        $modul = Module::query()->pluck('id', 'slug');
        $site = Site::query()->orderBy('id')->pluck('id');

        $training = Kuesioner::buat(['module_id' => $modul['evaluasi-training'], 'name' => 'Evaluasi training (contoh)', 'description' => 'Bantu kami memperbaiki training berikutnya.']);
        $bagian = $training->sections()->firstOrFail();
        $bagian->update(['name' => 'Penilaian training']);
        foreach ([
            ['Materi training mudah dipahami.', J::Skala, []],
            ['Pemateri menguasai materi.', J::Skala, []],
            ['Metode apa yang paling membantu Anda?', J::Ganda, ['pilihan' => [['kunci' => 'praktik', 'label' => 'Praktik lapangan'], ['kunci' => 'video', 'label' => 'Video'], ['kunci' => 'diskusi', 'label' => 'Diskusi kelompok']]]],
            ['Apakah Anda sudah menerapkan materinya?', J::YaTidak, ['htmlId' => 'terapkan']],
            ['Apa yang menghambat penerapannya?', J::Paragraf, ['is_required' => false, 'syarat' => ['kunci' => 'terapkan', 'nilai' => ['tidak']]]],
        ] as $i => [$teks, $jenis, $opsi]) {
            $bagian->fields()->create(['name' => $teks, 'type' => $jenis->value, 'ordering' => $i + 1, 'options' => $opsi]);
        }
        foreach ($site->take(2) as $id) {
            $training->links()->create(['site_id' => $id]);
        }

        $rumah = Kuesioner::buat(['module_id' => $modul['safety-off-the-job'], 'name' => 'Safety off the job (contoh)']);
        $rumah->tulisBagian('responden', ['kenal' => 'id'] + DaftarBagian::ambil('responden')->bawaan());
        $kelompok = ['Foreman' => 'pengawas', 'Supervisor' => 'pengawas', 'Kepala Departemen' => 'management', 'PJO' => 'management'];
        $rumah->tulisBagian('jabatan', ['jabatan' => Position::query()->orderBy('id')->get()->map(fn (Position $p) => [
            'kunci' => "j{$p->id}", 'nama' => $p->name, 'kelompok' => $kelompok[$p->name] ?? 'pekerja', 'position_ids' => [$p->id],
        ])->all()] + DaftarBagian::ambil('jabatan')->bawaan());
        $bagian = $rumah->sections()->firstOrFail();
        foreach ([
            ['Saya memakai sabuk pengaman saat berkendara di luar jam kerja.', []],
            ['Keluarga saya tahu nomor yang dihubungi saat keadaan darurat.', []],
            ['Saya membahas keselamatan di luar pekerjaan bersama tim saya.', ['kelompok' => ['pengawas', 'management']]],
        ] as $i => [$teks, $opsi]) {
            $bagian->fields()->create(['name' => $teks, 'type' => J::Skala->value, 'ordering' => $i + 1, 'options' => $opsi]);
        }
        $rumah->links()->create(['site_id' => $site[0]]);
    }
}
