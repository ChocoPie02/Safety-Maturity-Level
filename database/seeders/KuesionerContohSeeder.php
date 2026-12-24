<?php

namespace Database\Seeders;

use App\Builder\DaftarBagian;
use App\Dashboard\Papan;
use App\Enums\JenisPertanyaan as J;
use App\Models\Department;
use App\Models\Kuesioner;
use App\Models\Module;
use App\Models\Position;
use App\Models\Site;
use App\Services\EksporJawaban;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Dua kuesioner karangan: satu tanpa identitas, satu dengan ID dan jabatan. */
class KuesionerContohSeeder extends Seeder
{
    public function run(): void
    {
        if (! Kuesioner::query()->where('name', 'Evaluasi training (contoh)')->exists()) {
            $this->kuesioner();
        }
        $this->jawaban();
    }

    /** Jawaban karangan, supaya tab Jawaban dan Rekap langsung ada isinya. */
    private function jawaban(): void
    {
        $k = Kuesioner::query()->where('name', 'Evaluasi training (contoh)')->first();
        if (! $k || $k->responses()->count() >= EksporJawaban::MINIMAL) {
            return;
        }
        $isi = fn (J $j, int $n): string => match ($j) {
            J::Skala => (string) [4, 5, 4, 3, 5, 4, 2, 4][$n % 8],
            J::Ganda => ['["praktik"]', '["praktik","video"]', '["diskusi"]', '["praktik","diskusi"]'][$n % 4],
            J::YaTidak => $n % 4 ? 'ya' : 'tidak',
            default => ['Alatnya belum tersedia.', 'Belum ada waktu untuk mencoba.', 'Perlu pendampingan pengawas.'][$n % 3],
        };
        $departemen = Department::query()->where('is_active', true)->orderBy('id')->limit(2)->get();
        foreach ($k->links()->with('site')->orderBy('id')->limit(2)->get() as $urutan => $link) {
            foreach (range(1, 12 + 3 * $urutan) as $n) {
                $r = $k->responses()->create(['status' => 'NEW', 'notes' => '']);
                $r->konteks()->create(['share_link_id' => $link->id, 'kunci_kirim' => (string) Str::uuid(), 'site_id' => $link->site_id, 'site_name' => $link->site->name, 'department_id' => $departemen[$n % 2]->id, 'department_name' => $departemen[$n % 2]->name, 'data_umum' => []]);
                foreach ($k->pertanyaan() as $p) {
                    if (! $p->opsi('syarat') || $n % 4 === 0) {
                        $r->fieldsResponses()->create(['form_id' => $k->id, 'field_id' => $p->id, 'response' => $isi($p->jenis(), $n + $p->ordering * ($p->jenis() === J::Skala ? 1 : 0))]);
                    }
                }
            }
            $link->increment('terpakai', 12 + 3 * $urutan);
        }
        Papan::simpanDraf($k, Papan::awal($k));
        Papan::publikasikan($k);
    }

    private function kuesioner(): void
    {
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
