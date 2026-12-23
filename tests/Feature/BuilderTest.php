<?php

use App\Enums\IzinModul;
use App\Enums\JenisPertanyaan as J;
use App\Enums\Peran;
use App\Filament\Resources\KuesionerResource;
use App\Filament\Resources\KuesionerResource\Pages\BuilderKuesioner;
use App\Filament\Resources\KuesionerResource\Pages\DaftarKuesioner;
use App\Filament\Resources\KuesionerResource\Pages\JawabanKuesioner;
use App\Filament\Resources\KuesionerResource\Pages\LinkKuesioner;
use App\Livewire\Builder\Jabatan;
use App\Livewire\Builder\Pertanyaan as LayarPertanyaan;
use App\Livewire\Builder\Responden;
use App\Models\Kuesioner;
use App\Models\Module;
use App\Models\Pertanyaan;
use App\Models\Position;
use App\Models\Respon;
use App\Models\ResponseContext;
use App\Models\ShareLink;
use App\Models\Site;
use App\Models\User;
use App\Services\EksporJawaban;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Str;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;

beforeEach(function () {
    $this->a = Site::query()->create(['name' => 'Site A']);
    $this->b = Site::query()->create(['name' => 'Site B']);
    $this->modul = Module::query()->create(['slug' => 'uji', 'name' => 'Modul uji']);
    $this->pusat = akun(Peran::SuperAdmin);
    $this->actingAs($this->pusat);
    $this->k = Kuesioner::buat(['module_id' => $this->modul->id, 'name' => 'Kuesioner uji']);
    $this->bagian = $this->k->sections()->first();
});

function adminSite(Site $s, Module $m): User
{
    return akun(Peran::SiteAdmin, $s)->givePermissionTo(IzinModul::KelolaKuesioner->untuk($m));
}

function jawabanMasuk(Kuesioner $k, Site $s, int $n = 1, string $isi = '3'): void
{
    $l = $k->links()->firstOrCreate(['site_id' => $s->id]);
    for ($i = 0; $i < $n; $i++) {
        $r = $k->responses()->create(['status' => 'NEW']);
        foreach ($k->pertanyaan() as $p) {
            $r->fieldsResponses()->create(['form_id' => $k->id, 'field_id' => $p->id, 'response' => $isi]);
        }
        ResponseContext::query()->create(['response_id' => $r->id, 'share_link_id' => $l->id, 'kunci_kirim' => (string) Str::uuid(), 'site_id' => $s->id, 'site_name' => $s->name, 'data_umum' => []]);
    }
}

it('membuat kuesioner lalu membuka Builder-nya', function () {
    Livewire::test(DaftarKuesioner::class)->callAction('create', ['name' => 'Evaluasi induksi', 'module_id' => $this->modul->id])->assertHasNoActionErrors();
    $k = Kuesioner::query()->firstWhere('name', 'Evaluasi induksi');
    expect($k->sections()->count())->toBe(1)->and($k->isiBagian('responden')['kenal'])->toBe('tanpa');
    $this->get(KuesionerResource::getUrl('builder', ['record' => $k]))->assertOk()->assertSee('Evaluasi induksi')->assertSee('Data responden')->assertDontSee('Bolt');
    $this->get(KuesionerResource::getUrl())->assertOk()->assertSee('Evaluasi induksi');
});

it('menambah, mengubah, dan mengurutkan pertanyaan setiap jenis', function () {
    $layar = Livewire::test(LayarPertanyaan::class, ['kuesioner' => $this->k]);
    foreach (J::cases() as $j) {
        $isi = ['section_id' => $this->bagian->id, 'name' => "Tanya {$j->value}", 'type' => $j->value, 'is_required' => true];
        if (in_array($j, [J::Tunggal, J::Ganda], true)) {
            $isi['pilihan'] = [['kunci' => 'a', 'label' => 'Satu'], ['kunci' => 'b', 'label' => 'Dua']];
        }
        $layar->callAction(['tambahPertanyaan'], $isi, ['bagian' => $this->bagian->id])->assertHasNoErrors();
    }
    $semua = $this->k->fresh()->pertanyaan();
    expect($semua->map->type->all())->toBe(array_column(J::cases(), 'value'))
        ->and($semua[1]->pilihan())->toBe(['a' => 'Satu', 'b' => 'Dua'])
        ->and($semua->map->kunci()->unique()->count())->toBe(8);

    $layar->callAction('ubahPertanyaan', ['name' => 'Tanya baru', 'type' => 'angka', 'min' => 1, 'maks' => 9], ['pertanyaan' => $semua[0]->id])->assertHasNoErrors();
    expect($semua[0]->fresh())->name->toBe('Tanya baru')->type->toBe('angka')->and($semua[0]->fresh()->opsi('maks'))->toEqual(9);

    $layar->call('geserPertanyaan', $semua[0]->id, 1);
    expect($this->k->fresh()->pertanyaan()->pluck('id')->take(2)->all())->toBe([$semua[1]->id, $semua[0]->id]);
    $layar->call('urutkan', $this->bagian->id, $semua->pluck('id')->reverse()->map(strval(...))->values()->all());
    expect($this->k->fresh()->pertanyaan()->pluck('id')->all())->toBe($semua->pluck('id')->reverse()->values()->all());
    $layar->callAction('ubahPertanyaan', ['name' => '', 'type' => 'tunggal', 'pilihan' => []], ['pertanyaan' => $semua[0]->id])->assertHasErrors();
});

it('menjaga syarat tampil saat pertanyaan digeser, diubah, atau dihapus', function () {
    $a = $this->bagian->fields()->create(['name' => 'Asal', 'type' => 'ya_tidak', 'ordering' => 1, 'options' => ['htmlId' => 'asal']]);
    $b = $this->bagian->fields()->create(['name' => 'Lanjutan', 'type' => 'teks', 'ordering' => 2]);
    $layar = Livewire::test(LayarPertanyaan::class, ['kuesioner' => $this->k])
        ->callAction('ubahPertanyaan', ['syarat_kunci' => 'asal', 'syarat_nilai' => ['ya']], ['pertanyaan' => $b->id])->assertHasNoErrors();
    expect($b->fresh()->opsi('syarat'))->toBe(['kunci' => 'asal', 'nilai' => ['ya']]);

    $layar->call('geserPertanyaan', $b->id, -1)->assertNotified('Belum disimpan');
    $layar->callAction('hapusPertanyaan', arguments: ['pertanyaan' => $a->id])->assertNotified('Belum disimpan');
    expect($this->k->fresh()->pertanyaan()->pluck('id')->all())->toBe([$a->id, $b->id]);
    $layar->callAction('hapusPertanyaan', arguments: ['pertanyaan' => $b->id])->callAction('hapusPertanyaan', arguments: ['pertanyaan' => $a->id]);
    expect($this->k->fresh()->pertanyaan())->toHaveCount(0);
});

it('mengunci jenis dan pilihan pertanyaan yang sudah dijawab', function () {
    $p = $this->bagian->fields()->create(['name' => 'Lama', 'type' => 'tunggal', 'ordering' => 1, 'options' => ['pilihan' => [['kunci' => 'a', 'label' => 'A'], ['kunci' => 'b', 'label' => 'B']]]]);
    jawabanMasuk($this->k->fresh(), $this->a, 1, 'a');
    $layar = Livewire::test(LayarPertanyaan::class, ['kuesioner' => $this->k])->assertSee('Sembunyikan')
        ->callAction('ubahPertanyaan', ['name' => 'Lebih rapi', 'type' => 'teks', 'pilihan' => []], ['pertanyaan' => $p->id])->assertHasNoErrors();
    expect($p->fresh())->name->toBe('Lebih rapi')->type->toBe('tunggal')->and($p->fresh()->pilihan())->toBe(['a' => 'A', 'b' => 'B'])->and($p->perubahan()->count())->toBe(1);

    $layar->callAction('hapusPertanyaan', arguments: ['pertanyaan' => $p->id])->assertNotified('Belum disimpan');
    $layar->call('sembunyikan', $p->id)->assertSee('Tampilkan lagi');
    expect(Pertanyaan::query()->find($p->id)->opsi('is_active'))->toBeFalse()->and($p->fieldResponses()->count())->toBe(1);
});

it('tidak bisa mengubah pertanyaan kuesioner lain lewat layar ini', function () {
    $lain = Kuesioner::buat(['module_id' => $this->modul->id, 'name' => 'Lain']);
    $p = $lain->sections()->first()->fields()->create(['name' => 'Milik lain', 'type' => 'teks', 'ordering' => 1]);
    Livewire::test(LayarPertanyaan::class, ['kuesioner' => $this->k])->call('sembunyikan', $p->id)->assertNotFound();
    expect($p->fresh()->opsi('is_active'))->toBeTrue();
});

it('memasang, menyimpan, melepas, dan memasang lagi bagian jabatan', function () {
    $op = Position::query()->create(['name' => 'Operator']);
    Livewire::test(BuilderKuesioner::class, ['record' => $this->k->id])->callAction('tambahBagian', ['bagian' => 'jabatan'])->assertSet('bagian', 'jabatan');

    $layar = Livewire::test(Jabatan::class, ['kuesioner' => $this->k->fresh()])->callAction(TestAction::make('ambil')->schemaComponent(schema: 'form'))->call('simpan')->assertHasNoErrors();
    $isi = $this->k->fresh()->isiBagian('jabatan');
    expect($isi['jabatan'])->toHaveCount(1)->and($isi['jabatan'][0])->toMatchArray(['nama' => 'Operator', 'kelompok' => 'pekerja'])
        ->and(array_map(intval(...), $isi['jabatan'][0]['position_ids']))->toBe([$op->id]);

    Livewire::test(BuilderKuesioner::class, ['record' => $this->k->id, 'bagian' => 'jabatan'])->set('bagian', 'jabatan')->callAction('lepasBagian');
    expect($this->k->fresh()->isiBagian('jabatan'))->toBeNull();
    $this->k->fresh()->pasang('jabatan');
    expect($this->k->fresh()->isiBagian('jabatan'))->toBe($isi);

    // Kelompok yang masih dipakai pertanyaan tidak bisa hilang begitu saja.
    $this->bagian->fields()->create(['name' => 'Khusus', 'type' => 'teks', 'ordering' => 1, 'options' => ['kelompok' => ['pengawas']]]);
    $data = Livewire::test(Jabatan::class, ['kuesioner' => $this->k->fresh()]);
    $data->set('data.kelompok', array_filter($data->get('data.kelompok'), fn ($x) => $x['kunci'] !== 'pengawas'))->call('simpan')->assertNotified('Belum disimpan');
    expect($this->k->fresh()->kelompok())->toHaveKey('pengawas');
});

it('menyalin jabatan dari kuesioner lain tanpa mengubah asalnya', function () {
    $lain = Kuesioner::buat(['module_id' => $this->modul->id, 'name' => 'Asal']);
    $lain->tulisBagian('jabatan', $isi = ['kelompok' => [['kunci' => 'x', 'nama' => 'Tim X']], 'jabatan' => [['kunci' => 'j', 'nama' => 'Juru', 'kelompok' => 'x', 'position_ids' => []]]]);
    $this->k->pasang('jabatan');
    Livewire::test(Jabatan::class, ['kuesioner' => $this->k->fresh()])->callAction(TestAction::make('salinJabatan')->schemaComponent(schema: 'form'), ['asal' => $lain->id])->call('simpan')->assertHasNoErrors();
    expect($this->k->fresh()->kelompok())->toBe(['x' => 'Tim X']);
    $this->k->fresh()->tulisBagian('jabatan', ['kelompok' => [], 'jabatan' => []]);
    expect($lain->fresh()->isiBagian('jabatan'))->toEqual($isi);
});

it('mengatur data responden', function () {
    $layar = Livewire::test(Responden::class, ['kuesioner' => $this->k]);
    $umum = $layar->get('data.umum');
    $umum[array_key_first($umum)]['aktif'] = true;
    $layar->set('data.umum', $umum)->set('data.kenal', 'id')->call('simpan')->assertHasNoErrors();
    expect($this->k->fresh()->punyaIdentitas())->toBeTrue()->and($this->k->fresh()->isiBagian('responden')['umum'][0]['aktif'])->toBeTrue();
    $umum[array_key_first($umum)]['pilihan'] = ['satu'];
    $layar->set('data.umum', $umum)->call('simpan')->assertHasErrors();
});

it('membuat link untuk beberapa site, menutup, dan membatasi admin site pada sitenya', function () {
    $this->bagian->fields()->create(['name' => 'P', 'type' => 'skala', 'ordering' => 1]);
    $layar = Livewire::test(LinkKuesioner::class, ['record' => $this->k->id])->callAction('buatLink', ['site' => [$this->a->id, $this->b->id], 'batas' => 10])->assertHasNoActionErrors();
    [$la, $lb] = ShareLink::query()->orderBy('site_id')->get();
    expect($la->token)->not->toBe($lb->token)->and(strlen($la->token))->toBe(14)->and($la->batas)->toBe(10);
    $layar->callTableAction('saklar', $la);
    expect($la->fresh()->is_active)->toBeFalse();
    $layar->mountTableAction('qr', $la)->assertMountedActionModalSeeHtml('<svg');

    $this->actingAs(adminSite($this->a, $this->modul));
    $layar = Livewire::test(LinkKuesioner::class, ['record' => $this->k->id])->assertCanSeeTableRecords([$la])->assertCanNotSeeTableRecords([$lb]);
    $layar->callAction('buatLink', ['site' => [$this->b->id]])->assertHasActionErrors();
    Livewire::test(LinkKuesioner::class, ['record' => $this->k->id])->callAction('buatLink', ['site' => [$this->a->id]])->assertHasNoActionErrors();
    expect(ShareLink::query()->where('site_id', $this->b->id)->count())->toBe(1);
});

it('memberi akses menurut izin modul, site, dan peran', function () {
    $halaman = fn (string $x) => KuesionerResource::getUrl($x, ['record' => $this->k]);
    $tanpaIzin = akun(Peran::SiteAdmin, $this->a);
    foreach (['builder', 'link', 'jawaban'] as $x) {
        expect($this->actingAs($tanpaIzin)->get($halaman($x))->status())->toBeIn([403, 404]);
    }
    $this->get(KuesionerResource::getUrl())->assertForbidden();
    $this->get("/pratinjau/{$this->k->id}")->assertForbidden();

    // Kuesioner semua site: admin site membuat link, tetapi tidak mengubah isinya.
    $admin = adminSite($this->a, $this->modul);
    $this->actingAs($admin)->get($halaman('builder'))->assertForbidden();
    $this->get($halaman('link'))->assertOk()->assertDontSee('/builder');
    Livewire::test(LayarPertanyaan::class, ['kuesioner' => $this->k])->assertForbidden();

    // Kuesioner buatan admin site hanya untuk sitenya.
    Livewire::test(DaftarKuesioner::class)->callAction('create', ['name' => 'Punya A', 'module_id' => $this->modul->id])->assertHasNoActionErrors();
    $punyaA = Kuesioner::query()->firstWhere('name', 'Punya A');
    expect($punyaA->site_id)->toBe($this->a->id);
    $this->get(KuesionerResource::getUrl('builder', ['record' => $punyaA]))->assertOk();
    $this->actingAs(adminSite($this->b, $this->modul))->get(KuesionerResource::getUrl('link', ['record' => $punyaA]))->assertNotFound();

    $modulLain = Module::query()->create(['slug' => 'lain', 'name' => 'Modul lain']);
    $this->actingAs($admin);
    Livewire::test(DaftarKuesioner::class)->callAction('create', ['name' => 'Terlarang', 'module_id' => $modulLain->id])->assertHasActionErrors();
    expect(Kuesioner::query()->where('name', 'Terlarang')->exists())->toBeFalse();
});

it('menampilkan jawaban per site dan menahan yang kurang dari 5 jika memakai identitas', function () {
    $this->bagian->fields()->create(['name' => 'P', 'type' => 'skala', 'ordering' => 1]);
    $k = $this->k->fresh();
    jawabanMasuk($k, $this->a, 5);
    jawabanMasuk($k, $this->b, 4);
    $diB = Respon::query()->whereHas('konteks', fn ($q) => $q->where('site_id', $this->b->id))->get();

    Livewire::test(JawabanKuesioner::class, ['record' => $k->id])->assertCountTableRecords(9)->assertSee('3 - Netral');
    $k->tulisBagian('responden', ['kenal' => 'id', 'umum' => []]);
    Livewire::test(JawabanKuesioner::class, ['record' => $k->id])->assertCountTableRecords(5)->assertCanNotSeeTableRecords($diB)->assertSee('9 jawaban masuk');

    $this->actingAs(adminSite($this->b, $this->modul));
    Livewire::test(JawabanKuesioner::class, ['record' => $k->id])->assertCountTableRecords(0)->assertSee('4 jawaban masuk')->assertSee('Belum bisa ditampilkan')->assertActionHidden('ekspor');
});

it('mengekspor jawaban sebagai teks, bukan rumus', function () {
    $this->bagian->fields()->create(['name' => 'Saran', 'type' => 'teks', 'ordering' => 1]);
    jawabanMasuk($this->k->fresh(), $this->a, 1, '=1+1');
    Livewire::test(JawabanKuesioner::class, ['record' => $this->k->id])->callAction('ekspor')->assertFileDownloaded('jawaban-kuesioner-uji-'.now()->format('Y-m-d').'.xlsx');

    $berkas = EksporJawaban::unduh($this->k->fresh(), $this->pusat)->getFile()->getPathname();
    expect((string) shell_exec('unzip -p '.escapeshellarg($berkas).' xl/worksheets/sheet1.xml'))->toContain('=1+1')->not->toContain('<f>');
    $baca = new Reader;
    $baca->open($berkas);
    $baris = [];
    foreach ($baca->getSheetIterator() as $s) {
        foreach ($s->getRowIterator() as $r) {
            $baris[] = $r->toArray();
        }
    }
    expect($baris)->toHaveCount(2)->and(end($baris[0]))->toBe('Saran')->and(end($baris[1]))->toBe('=1+1');
    unlink($berkas);
});
