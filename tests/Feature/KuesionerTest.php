<?php

use App\Enums\JenisPertanyaan as J;
use App\Enums\KeadaanLink;
use App\Enums\Peran;
use App\Exceptions\KirimanDitolak;
use App\Kuesioner\PenerimaJawaban;
use App\Models\ButirJawaban;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Kuesioner;
use App\Models\Module;
use App\Models\Participation;
use App\Models\Pertanyaan;
use App\Models\Position;
use App\Models\QuestionChange;
use App\Models\Respon;
use App\Models\ResponseContext;
use App\Models\ShareLink;
use App\Models\Site;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->site = Site::query()->create(['name' => 'Site A']);
    $this->dep = Department::query()->create(['name' => 'Produksi']);
    $this->modul = Module::query()->create(['slug' => 'uji', 'name' => 'Uji']);
    $this->k = Kuesioner::buat(['module_id' => $this->modul->id, 'name' => 'Kuesioner uji']);
});

/** @param array<string, mixed> $opsi */
function tanya(Kuesioner $k, string $kunci, J $jenis = J::Skala, array $opsi = []): Pertanyaan
{
    $b = $k->sections()->firstOrFail();

    return $b->fields()->create(['name' => "Pertanyaan $kunci", 'type' => $jenis->value, 'ordering' => $b->fields()->count() + 1, 'options' => ['htmlId' => $kunci, ...$opsi]]);
}

/** @param array<string, mixed> $isi */
function taut(Kuesioner $k, array $isi = []): ShareLink
{
    return $k->links()->create(['site_id' => test()->site->id, 'department_id' => test()->dep->id, ...$isi]);
}

/**
 * @param  array<string, mixed>  $jawab
 * @param  array<string, mixed>  $isi
 */
function kirim(ShareLink $l, array $jawab, array $isi = []): TestResponse
{
    return test()->postJson("/k/{$l->token}", ['kirim' => (string) Str::uuid(), 'jawab' => $jawab, ...$isi]);
}

function orang(string $no, string $nama, Position $p): Employee
{
    return Employee::query()->create(['employee_no' => $no, 'name' => $nama, 'position_id' => $p->id, 'department_id' => test()->dep->id, 'site_id' => test()->site->id]);
}

it('menyimpan tiap jenis jawaban dengan benar, termasuk angka 0', function () {
    $pilihan = ['pilihan' => [['kunci' => 'a', 'label' => 'Satu'], ['kunci' => 'b', 'label' => 'Dua'], ['kunci' => 'c', 'label' => 'Tiga']]];
    $harap = [
        [J::Skala, [], '4', '4', '4 - Setuju'], [J::Tunggal, $pilihan, 'b', 'b', 'Dua'], [J::Ganda, $pilihan, ['c', 'a'], '["a","c"]', 'Satu, Tiga'],
        [J::YaTidak, [], 'tidak', 'tidak', 'Tidak'], [J::Angka, ['min' => 0], 0, '0', '0'], [J::Angka, [], '7.5', '7.5', '7,5'],
        [J::Tanggal, [], '2026-12-01', '2026-12-01', '1 Desember 2026'], [J::Teks, [], ' pendek ', 'pendek', 'pendek'], [J::Paragraf, [], "satu\ndua", "satu\ndua", "satu\ndua"],
    ];
    foreach ($harap as $i => [$jenis, $opsi]) {
        tanya($this->k, "p$i", $jenis, $opsi);
    }
    $l = taut($this->k);
    $this->get("/k/{$l->token}")->assertOk()->assertSee('Kuesioner uji')->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertCookieMissing(config('session.cookie'));

    kirim($l, collect($harap)->mapWithKeys(fn ($h, $i) => ["p$i" => $h[2]])->all())->assertOk();
    $simpan = ButirJawaban::query()->orderBy('field_id')->pluck('response')->all();
    expect($simpan)->toBe(array_column($harap, 3))->and($l->refresh()->terpakai)->toBe(1);
    foreach ($harap as $i => [$jenis, $opsi, , $x, $tulisan]) {
        expect($jenis->tampilkan($x, $opsi))->toBe($tulisan);
    }
});

it('menolak jawaban yang tidak sah', function (J $jenis, array $opsi, mixed $nilai) {
    tanya($this->k, 'p', $jenis, $opsi);
    kirim(taut($this->k), ['p' => $nilai])->assertStatus(422)->assertJsonPath('sebab', 'isian');
    expect(Respon::query()->count())->toBe(0);
})->with([
    'skala di luar 1-5' => [J::Skala, [], '6'], 'skala nol' => [J::Skala, [], '0'], 'pilihan asing' => [J::Tunggal, ['pilihan' => [['kunci' => 'a', 'label' => 'A']]], 'z'],
    'ganda asing' => [J::Ganda, ['pilihan' => [['kunci' => 'a', 'label' => 'A']]], ['a', 'z']], 'ganda kembar' => [J::Ganda, ['pilihan' => [['kunci' => 'a', 'label' => 'A']]], ['a', 'a']],
    'angka teks' => [J::Angka, [], '1e5'], 'angka kecil' => [J::Angka, ['min' => 1], 0], 'tanggal palsu' => [J::Tanggal, [], '2026-02-30'], 'teks panjang' => [J::Teks, [], str_repeat('a', 256)],
    'larik untuk teks' => [J::Teks, [], ['x']], 'kosong' => [J::Paragraf, [], '  '],
]);

it('menolak link yang salah, belum dibuka, ditutup, atau penuh, juga saat mengirim', function () {
    tanya($this->k, 'p');
    $this->get('/k/tidakadaaaaaaa')->assertNotFound();
    $this->postJson('/k/tidakadaaaaaaa', ['kirim' => (string) Str::uuid(), 'jawab' => ['p' => '3']])->assertForbidden();

    foreach ([[['buka_pada' => now()->addDay()], KeadaanLink::BelumDibuka], [['tutup_pada' => now()->subMinute()], KeadaanLink::Ditutup], [['is_active' => false], KeadaanLink::Ditutup]] as [$isi, $keadaan]) {
        $l = taut($this->k, $isi);
        expect($l->keadaan())->toBe($keadaan);
        $this->get("/k/{$l->token}")->assertForbidden()->assertSee($keadaan->pesan()['judul']);
        kirim($l, ['p' => '3'])->assertForbidden()->assertJsonPath('sebab', 'ditutup');
    }

    $l = taut($this->k, ['batas' => 1]);
    kirim($l, ['p' => '3'])->assertOk();
    kirim($l, ['p' => '3'])->assertForbidden();
    $this->get("/k/{$l->token}")->assertForbidden()->assertSee('sudah penuh');

    $l = taut($this->k);
    $this->k->update(['is_active' => false]);
    kirim($l, ['p' => '3'])->assertForbidden();
    expect(Respon::query()->count())->toBe(1);
});

it('tidak menghitung dua kali kiriman ulang yang sama', function () {
    tanya($this->k, 'p');
    $l = taut($this->k, ['batas' => 1]);
    $kunci = (string) Str::uuid();
    kirim($l, ['p' => '3'], ['kirim' => $kunci])->assertOk();
    kirim($l, ['p' => '3'], ['kirim' => $kunci])->assertOk();
    expect(Respon::query()->count())->toBe(1)->and($l->refresh()->terpakai)->toBe(1);
});

it('mengikuti syarat dan kelompok di server, bukan hanya di layar', function () {
    $this->k->tulisBagian('jabatan', ['kelompok' => [['kunci' => 'kerja', 'nama' => 'Pekerja'], ['kunci' => 'awas', 'nama' => 'Pengawas']], 'jabatan' => [
        ['kunci' => 'op', 'nama' => 'Operator', 'kelompok' => 'kerja', 'position_ids' => []], ['kunci' => 'fo', 'nama' => 'Foreman', 'kelompok' => 'awas', 'position_ids' => []],
    ]]);
    tanya($this->k, 'a', J::YaTidak);
    tanya($this->k, 'b', J::Teks, ['syarat' => ['kunci' => 'a', 'nilai' => ['ya']]]);
    tanya($this->k, 'c', J::Skala, ['kelompok' => ['awas']]);
    $l = taut($this->k);

    kirim($l, ['a' => 'tidak'])->assertStatus(422); // jabatan belum dipilih
    kirim($l, ['a' => 'ya'], ['jabatan' => 'op'])->assertStatus(422); // b wajib karena a = ya
    kirim($l, ['a' => 'tidak'], ['jabatan' => 'fo'])->assertStatus(422); // c wajib untuk pengawas
    kirim($l, ['a' => 'tidak', 'b' => 'sisa', 'c' => '5'], ['jabatan' => 'op'])->assertOk();
    expect(ButirJawaban::query()->pluck('response')->all())->toBe(['tidak']) // jawaban yang tidak muncul tidak ikut disimpan
        ->and(ResponseContext::query()->first()->only(['kelompok_nama', 'jabatan_nama']))->toBe(['kelompok_nama' => 'Pekerja', 'jabatan_nama' => 'Operator']);

    // Bagian yang dilepas tidak berlaku, dan isinya kembali saat dipasang lagi.
    $this->k->lepas('jabatan');
    $this->get("/k/{$l->token}")->assertDontSee('Foreman');
    kirim($l, ['a' => 'tidak'])->assertStatus(422); // c kini untuk semua
    $this->k->pasang('jabatan');
    $this->get("/k/{$l->token}")->assertSee('Foreman');
});

it('mengenali karyawan lewat ID dan nama tanpa menghubungkannya ke jawaban', function () {
    $foreman = Position::query()->create(['name' => 'Foreman']);
    orang('1001', 'M. Yusuf Contoh', $foreman);
    $this->k->tulisBagian('responden', ['kenal' => 'id', 'umum' => []]);
    $this->k->tulisBagian('jabatan', ['kelompok' => [['kunci' => 'awas', 'nama' => 'Pengawas']], 'jabatan' => [['kunci' => 'fo', 'nama' => 'Foreman', 'kelompok' => 'awas', 'position_ids' => [$foreman->id]]]]);
    tanya($this->k, 'p');
    $l = taut($this->k, ['department_id' => null]);

    $salahNama = $this->postJson("/k/{$l->token}/kenal", ['id' => '1001', 'nama' => 'Orang Lain'])->assertStatus(422)->json('pesan');
    $salahId = $this->postJson("/k/{$l->token}/kenal", ['id' => '9999', 'nama' => 'M. Yusuf Contoh'])->assertStatus(422)->json('pesan');
    expect($salahNama)->toBe($salahId)->not->toContain('Yusuf');
    $this->postJson("/k/{$l->token}/kenal", ['id' => ' 1001 ', 'nama' => 'm yusuf  CONTOH'])->assertOk()->assertExactJson(['jabatan' => 'fo']);

    kirim($l, ['p' => '3'])->assertStatus(422)->assertJsonPath('sebab', 'identitas');
    kirim($l, ['p' => '3'], ['id' => '1001', 'nama' => 'M. Yusuf Contoh'])->assertOk();
    kirim($l, ['p' => '5'], ['id' => '1001', 'nama' => 'M. Yusuf Contoh'])->assertStatus(422)->assertJsonPath('sebab', 'sudah_mengisi');

    expect(Respon::query()->count())->toBe(1)->and(Participation::query()->count())->toBe(1)
        ->and(Respon::query()->first()->created_at->format('H:i:s'))->toBe('00:00:00');
    // Tidak ada kolom yang menyambungkan orang dengan jawabannya.
    $jejak = json_encode([DB::table('bolt_responses')->get(), DB::table('response_contexts')->get(), DB::table('bolt_field_responses')->get()]);
    expect($jejak)->not->toContain('Yusuf')->not->toContain('1001')->not->toContain('employee');
});

it('membatasi percobaan ID yang salah', function () {
    orang('1001', 'Budi Contoh', Position::query()->create(['name' => 'Operator']));
    $this->k->tulisBagian('responden', ['kenal' => 'id', 'umum' => []]);
    tanya($this->k, 'p');
    $l = taut($this->k);
    // Lewat pengiriman, supaya terlihat bahwa catatannya tidak ikut dibatalkan bersama transaksi.
    foreach (range(1, 8) as $i) {
        kirim($l, ['p' => '3'], ['id' => '1001', 'nama' => "Tebakan $i"]);
    }
    $this->postJson("/k/{$l->token}/kenal", ['id' => '1001', 'nama' => 'Budi Contoh'])->assertStatus(422)->assertJsonPath('pesan', fn (string $x) => str_contains($x, 'Terlalu banyak'));
});

it('tidak menghapus pertanyaan, bagian, atau kuesioner yang sudah dijawab', function () {
    $p = tanya($this->k, 'p', J::Tunggal, ['pilihan' => [['kunci' => 'a', 'label' => 'A']]]);
    $kosong = tanya($this->k, 'q', J::Teks, ['is_required' => false]);
    $l = taut($this->k);
    kirim($l, ['p' => 'a'])->assertOk();

    expect($p->fresh()->delete())->toBeFalse()->and($p->fresh()->forceDelete())->toBeFalsy()
        ->and($this->k->sections()->first()->delete())->toBeFalse()->and($this->k->fresh()->delete())->toBeFalse()->and($l->fresh()->delete())->toBeFalse()
        ->and($kosong->fresh()->delete())->toBeTrue();
    expect(ButirJawaban::query()->count())->toBe(1)->and($this->k->fresh()->pertanyaan()->modelKeys())->toBe([$p->id]);

    expect(fn () => $p->fresh()->update(['type' => 'teks']))->toThrow(LogicException::class)
        ->and(fn () => $p->fresh()->update(['options' => [...$p->fresh()->options, 'pilihan' => []]]))->toThrow(LogicException::class);
    $p->fresh()->update(['name' => 'Teks yang dirapikan']);
    expect(QuestionChange::query()->first()->only(['lama', 'baru']))->toBe(['lama' => 'Pertanyaan p', 'baru' => 'Teks yang dirapikan']);

    // Disembunyikan: tidak lagi ditanyakan, tetapi jawabannya tetap ada.
    $p->fresh()->update(['options' => [...$p->fresh()->options, 'is_active' => false]]);
    tanya($this->k, 'baru');
    $this->get("/k/{$l->token}")->assertDontSee('Teks yang dirapikan');
    expect(ButirJawaban::query()->where('field_id', $p->id)->count())->toBe(1);
});

it('menyimpan nama site dan departemen apa adanya saat dikirim', function () {
    tanya($this->k, 'p');
    kirim(taut($this->k), ['p' => '3'])->assertOk();
    $this->dep->update(['name' => 'Nama baru']);
    $this->site->update(['name' => 'Site baru']);
    expect(ResponseContext::query()->first()->only(['site_name', 'department_name']))->toBe(['site_name' => 'Site A', 'department_name' => 'Produksi']);
});

it('mewajibkan departemen dan data umum yang dinyalakan', function () {
    $this->k->tulisBagian('responden', ['kenal' => 'tanpa', 'umum' => [
        ['kunci' => 'usia', 'label' => 'Usia', 'pilihan' => ['Muda', 'Tua'], 'aktif' => true], ['kunci' => 'x', 'label' => 'Tidak dipakai', 'pilihan' => ['1', '2'], 'aktif' => false],
    ]]);
    tanya($this->k, 'p');
    $l = taut($this->k, ['department_id' => null]);
    $this->get("/k/{$l->token}")->assertSee('Usia')->assertDontSee('Tidak dipakai');
    kirim($l, ['p' => '3'], ['umum' => ['usia' => 'Muda']])->assertStatus(422);
    kirim($l, ['p' => '3'], ['departemen' => $this->dep->id, 'umum' => ['usia' => 'Asal']])->assertStatus(422);
    kirim($l, ['p' => '3'], ['departemen' => $this->dep->id, 'umum' => ['usia' => 'Muda']])->assertOk();
    expect(ResponseContext::query()->first()->data_umum)->toBe(['usia' => ['label' => 'Usia', 'nilai' => 'Muda']]);
});

it('menyalin kuesioner tanpa jawaban, dan salinannya berdiri sendiri', function () {
    tanya($this->k, 'a', J::YaTidak);
    tanya($this->k, 'b', J::Teks, ['syarat' => ['kunci' => 'a', 'nilai' => ['ya']]]);
    $this->k->pasang('jabatan');
    kirim(taut($this->k), [])->assertStatus(422);
    $baru = $this->k->fresh()->salin('Salinan', null);

    expect($baru->pertanyaan()->pluck('name')->all())->toBe(['Pertanyaan a', 'Pertanyaan b'])->and($baru->masalahSusunan())->toBeNull()
        ->and($baru->links()->count())->toBe(0);
    $baru->tulisBagian('jabatan', ['kelompok' => [['kunci' => 'z', 'nama' => 'Lain']], 'jabatan' => []]);
    expect($this->k->fresh()->kelompok())->toHaveKey('pekerja')->not->toHaveKey('z');
});

it('menutup semua halaman publik Bolt dan tidak mendaftar kuesioner di halaman depan', function () {
    tanya($this->k, 'p');
    foreach (['/bolt', '/bolt/entries', '/bolt/entry/1', "/bolt/{$this->k->slug}", "/bolt/{$this->k->slug}/x", '/k', '/kuesioner'] as $u) {
        $this->get($u)->assertNotFound();
    }
    $this->get('/')->assertRedirect('/masuk');
    $this->get('/masuk')->assertOk()->assertDontSee('Kuesioner uji')->assertDontSee('/k/');
    $this->get("/pratinjau/{$this->k->id}")->assertRedirect('/masuk');
    $this->actingAs(akun(Peran::SuperAdmin))->get('/bolt')->assertNotFound();
});

it('memeriksa batas lagi di dalam kunci', function () {
    tanya($this->k, 'p');
    $l = taut($this->k, ['batas' => 1]);
    $lama = ShareLink::query()->find($l->id); // dibaca sebelum kiriman pertama
    kirim($l, ['p' => '3'])->assertOk();
    expect($lama->keadaan())->toBe(KeadaanLink::Terbuka)
        ->and(fn () => app(PenerimaJawaban::class)->terima($lama, ['kirim' => (string) Str::uuid(), 'jawab' => ['p' => '3']]))->toThrow(KirimanDitolak::class);
});
