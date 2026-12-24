<?php

use App\Enums\IzinModul;
use App\Enums\Metode;
use App\Enums\Peran;
use App\Filament\Resources\MeasurementItemResource\Pages\DaftarItem;
use App\Filament\Resources\MeasurementItemResource\Pages\LihatItem;
use App\Models\Indicator;
use App\Models\ItemMethod;
use App\Models\MasterChange;
use App\Models\MeasurementItem;
use App\Models\Module;
use App\Models\Parameter;
use App\Models\Site;
use Database\Seeders\SmlMasterSeeder;
use Filament\Actions\EditAction;
use Illuminate\Support\Facades\DB;

use function Pest\Livewire\livewire;

function item(string $kode): MeasurementItem
{
    return MeasurementItem::query()->where('code', $kode)->firstOrFail();
}

it('memuat seluruh standar dengan jumlah tiap form yang benar', function () {
    expect([Indicator::query()->count(), Parameter::query()->count(), MeasurementItem::query()->count(), ItemMethod::query()->count()])->toBe([4, 24, 194, 305]);

    $jumlah = DB::table('item_methods')->selectRaw("concat(metode, ' ', kelompok) as form, count(*) as n")->groupBy('metode', 'kelompok')->pluck('n', 'form')->all();
    ksort($jumlah);
    expect($jumlah)->toBe([
        'ANL umum' => 7, 'FGD management' => 25, 'FGD pekerja' => 13, 'FGD pengawas' => 21, 'KS pekerja' => 13, 'KS pengawas' => 17,
        'OBS umum' => 9, 'PJ umum' => 1, 'TD umum' => 150, 'WWC management' => 14, 'WWC pekerja' => 12, 'WWC pengawas' => 23,
    ]);
});

it('memakai bobot yang berjumlah tepat 100 persen', function () {
    expect((float) Parameter::query()->sum('weight'))->toBe(1.0);
    foreach (Indicator::query()->with('parameters')->get() as $i) {
        expect(round((float) $i->parameters->sum('weight'), 4))->toBe((float) $i->weight);
    }
    expect(Parameter::query()->doesntHave('items')->count())->toBe(0);
});

it('tidak punya rubrik atau pertanyaan yang kosong', function () {
    foreach (MeasurementItem::query()->get() as $i) {
        expect(array_filter($i->rubrik(), fn (string $x) => trim($x) !== ''))->toHaveCount(5);
    }
    foreach (ItemMethod::query()->get() as $b) {
        expect(filled($b->pertanyaan))->toBe($b->metode->berpertanyaan());
    }
});

it('membetulkan kesalahan dari Excel dan mencatat yang aslinya', function () {
    expect(item('4.3.1')->rubrik_2)->toStartWith('Program Lingkungan Kerja')
        ->and(item('4.3.2')->rubrik_1)->toEndWith('<50%')
        ->and(item('2.2.8')->rubrik_5)->toContain('Elemen VII ')
        ->and(item('4.10.2')->rubrik_4)->toContain('Elemen VI ')
        ->and(item('2.3.6')->rubrik_4)->toEndWith('12.1/16 s.d 15.9/16')
        ->and(item('1.2.4')->methods->pluck('metode')->all())->toBe([Metode::Dokumen])
        ->and(item('1.2.24')->methods->pluck('metode')->all())->toBe([Metode::Dokumen])
        ->and(item('2.7.13')->methods->pluck('metode')->all())->toContain(Metode::Wawancara);
    expect(item('4.3.2')->perubahan()->sole()->only(['kolom', 'user_id']))->toBe(['kolom' => 'rubrik_1', 'user_id' => null]);
});

it('tidak menggandakan data atau menimpa perubahan admin saat diisi ulang', function () {
    item('1.1.1')->update(['name' => 'Nama baru']);
    $riwayat = MasterChange::query()->count();
    $this->seed(SmlMasterSeeder::class);
    expect([MeasurementItem::query()->count(), ItemMethod::query()->count(), MasterChange::query()->count()])->toBe([194, 305, $riwayat])
        ->and(item('1.1.1')->name)->toBe('Nama baru');
});

it('mengubah rubrik dan pertanyaan, lalu mencatat pelakunya', function () {
    $pusat = akun(Peran::SuperAdmin);
    $this->actingAs($pusat);
    $item = item('1.1.2');
    $butir = $item->methods->firstWhere('metode', Metode::Kuesioner);
    $lama = $butir->pertanyaan;

    livewire(LihatItem::class, ['record' => $item->id])->mountAction(EditAction::class)
        ->setActionData(['rubrik_1' => 'Rubrik baru', 'code' => '9.9.9', 'methods' => ["record-{$butir->id}" => ['id' => $butir->id, 'pertanyaan' => 'Pertanyaan baru']]])
        ->callMountedAction()->assertHasNoFormErrors()->assertSee('Rubrik baru')->assertSee('Pertanyaan baru');

    expect($item->fresh())->rubrik_1->toBe('Rubrik baru')->code->toBe('1.1.2');
    expect($butir->fresh()->pertanyaan)->toBe('Pertanyaan baru');
    expect($butir->perubahan()->sole()->only(['user_id', 'lama', 'baru']))->toBe(['user_id' => $pusat->id, 'lama' => $lama, 'baru' => 'Pertanyaan baru']);
    expect($item->perubahan()->sole()->only(['kolom', 'baru']))->toBe(['kolom' => 'rubrik_1', 'baru' => 'Rubrik baru']);
});

it('memakai atau menolak usulan pertanyaan', function () {
    $this->actingAs(akun(Peran::SuperAdmin));
    $a = item('2.2.29')->methods->firstWhere('metode', Metode::Fgd);
    livewire(LihatItem::class, ['record' => $a->measurement_item_id])->assertSee('Usulan pengganti')
        ->callAction('pakaiUsulan', arguments: ['butir' => $a->id])->assertDontSee('Usulan pengganti');
    expect($a->fresh())->pertanyaan->toBe($a->usulan)->usulan->toBeNull()->perlu_ditinjau->toBeNull();

    $b = item('2.7.13')->methods->firstWhere('metode', Metode::Wawancara);
    livewire(LihatItem::class, ['record' => $b->measurement_item_id])->callAction('biarkan', arguments: ['butir' => $b->id]);
    expect($b->fresh())->pertanyaan->toBe($b->pertanyaan)->perlu_ditinjau->toBeNull();
    livewire(LihatItem::class, ['record' => item('2.3.2')->id])->callAction('sudahDitinjau');
    expect(MeasurementItem::query()->perluDitinjau()->pluck('code')->all())->toBe(['2.6.17']);
});

it('membuat admin site hanya bisa membaca standar', function () {
    $this->actingAs(akun(Peran::SiteAdmin, Site::query()->create(['name' => 'Site A'])));
    $item = item('2.2.29');
    livewire(LihatItem::class, ['record' => $item->id])->assertActionHidden(EditAction::class)->assertSee($item->rubrik_5)->assertDontSee('Pakai usulan')
        ->assertActionHidden('pakaiUsulan')->assertActionHidden('biarkan')->assertActionHidden('sudahDitinjau');
    $this->get('/admin/riwayat-perubahan')->assertForbidden();
});

it('mencari item menurut kode, indikator, dan cara penilaian', function () {
    $this->actingAs(akun(Peran::SuperAdmin));
    livewire(DaftarItem::class)->searchTable('4.3.1')->assertCanSeeTableRecords([item('4.3.1')])->assertCountTableRecords(1);
    livewire(DaftarItem::class)->filterTable('metode', 'OBS')->assertCountTableRecords(9);
    livewire(DaftarItem::class)->filterTable('indikator', Indicator::query()->where('code', '1')->value('id'))->assertCountTableRecords(29);
    livewire(DaftarItem::class)->filterTable('tinjau')->assertCountTableRecords(4);
    $this->get('/admin/item-sml')->assertOk();
});

it('membuka halaman standar hanya untuk yang terkait SML', function () {
    $sml = Module::query()->where('slug', 'sml')->firstOrFail();
    $this->get('/standar')->assertRedirect('/masuk');
    $this->actingAs(akun(Peran::Assessor))->get('/standar?cari=4.3.1')->assertOk()->assertSee('4.3.1')->assertDontSee('4.3.2');
    $this->actingAs(akun(Peran::Viewer))->get('/standar')->assertForbidden();
    $this->actingAs(akun(Peran::Viewer)->givePermissionTo(IzinModul::LihatDashboard->untuk($sml)))->get('/standar?metode=PJ')->assertOk()->assertSee('1 item');
    $this->get('/standar?cari[]=x&metode=salah')->assertOk();
});

it('mencatat perubahan site, departemen, dan jabatan', function () {
    $pusat = akun(Peran::SuperAdmin);
    $this->actingAs($pusat);
    $site = Site::query()->create(['name' => 'Site Lama']);
    $site->update(['name' => 'Site Baru', 'is_active' => false]);
    $site->delete();
    expect(MasterChange::query()->where('user_id', $pusat->id)->orderBy('id')->get(['kolom', 'lama', 'baru'])->toArray())->toBe([
        ['kolom' => 'name', 'lama' => 'Site Lama', 'baru' => 'Site Baru'], ['kolom' => 'is_active', 'lama' => 'Ya', 'baru' => 'Tidak'], ['kolom' => 'hapus', 'lama' => 'Site Site Baru', 'baru' => null],
    ]);
    $this->get('/admin/riwayat-perubahan')->assertOk()->assertSee('Site Lama');
});
