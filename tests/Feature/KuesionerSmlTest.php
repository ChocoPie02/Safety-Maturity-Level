<?php

use App\Enums\Peran;
use App\Exceptions\KirimanDitolak;
use App\Filament\Resources\KuesionerResource\Pages\JawabanKuesioner;
use App\Kuesioner\PenerimaJawaban;
use App\Kuesioner\Susunan;
use App\Models\AssessmentPeriod;
use App\Models\Participation;
use App\Models\Pertanyaan;
use App\Models\ResponseContext;
use App\Models\Site;
use App\Penilaian\AlurPeriode;
use App\Penilaian\Pemenuhan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

use function Pest\Laravel\actingAs;
use function Pest\Livewire\livewire;

beforeEach(function () {
    [$this->a, $this->b] = [Site::query()->create(['name' => 'Site A']), Site::query()->create(['name' => 'Site B'])];
    karyawan($this->a, 'Operator', 6, 'O');
    karyawan($this->a, 'Foreman', 1, 'F');
    karyawan($this->a, 'PJO', 1, 'P');
    karyawan($this->b, 'Operator', 1, 'B');
    $this->p = periodeSml($this->a);
});

/** @param array<string, mixed> $isi */
function isiSml(AssessmentPeriod $p, string $no, string $nama, string $kelompok, ?int $skor = null, array $isi = []): TestResponse
{
    $s = new Susunan($p->kuesioner);
    $jawab = [];
    foreach ($s->yangMuncul($kelompok, []) as $i => $q) {
        $jawab[$q->kunci()] = (string) ($skor ?? $i % 3 + 3);
    }
    $umum = array_map(fn (array $u) => $u['pilihan'][0], array_column($s->umum, null, 'kunci'));

    return test()->postJson("/k/{$p->links()->firstOrFail()->token}", ['kirim' => (string) Str::uuid(), 'id' => $no, 'nama' => $nama, 'umum' => $umum, 'jawab' => $jawab, 'detik' => 200, ...$isi]);
}

it('memberi 17 pernyataan untuk Pengawas dan Management, 13 untuk Pekerja', function () {
    $s = new Susunan($this->p->kuesioner);
    expect($s->yangMuncul('pengawas', []))->toHaveCount(17)->and($s->yangMuncul('management', []))->toHaveCount(17)->and($s->yangMuncul('pekerja', []))->toHaveCount(13);

    isiSml($this->p, 'F1', 'Orang F 1', 'pengawas')->assertOk();
    isiSml($this->p, 'O1', 'Orang O 1', 'pekerja')->assertOk();
    // Orang yang jabatannya Operator tidak bisa mengirim jawaban form Pengawas.
    isiSml($this->p, 'O2', 'Orang O 2', 'pengawas')->assertUnprocessable();
    expect($this->p->kuesioner->responses()->withCount('fieldsResponses')->pluck('fields_responses_count')->sort()->values()->all())->toBe([13, 17]);
});

it('menolak ID yang salah, karyawan nonaktif, dan karyawan site lain', function () {
    isiSml($this->p, 'O1', 'Nama Lain', 'pekerja')->assertUnprocessable()->assertJson(['sebab' => 'identitas']);
    isiSml($this->p, 'B1', 'Orang B 1', 'pekerja')->assertUnprocessable()->assertSee('site lain');
    $this->a->employees()->where('employee_no', 'O1')->update(['is_active' => false]);
    isiSml($this->p, 'O1', 'Orang O 1', 'pekerja')->assertUnprocessable();
    expect(Participation::query()->count())->toBe(0);
});

it('menerima satu jawaban per orang per periode', function () {
    isiSml($this->p, 'O1', 'Orang O 1', 'pekerja')->assertOk();
    isiSml($this->p, 'O1', 'Orang O 1', 'pekerja')->assertUnprocessable()->assertJson(['sebab' => 'sudah_mengisi']);
    AlurPeriode::tutup($this->p);
    isiSml($this->p, 'O2', 'Orang O 2', 'pekerja')->assertForbidden();

    $baru = periodeSml($this->a);
    isiSml($baru, 'O1', 'Orang O 1', 'pekerja')->assertOk();
    expect(Participation::query()->pluck('period_id')->all())->toBe([$this->p->id, $baru->id]);
});

it('tidak menerima jawaban saat periode masih draf', function () {
    $draf = periodeSml($this->a, buka: false);
    $draf->links()->create(['form_id' => $draf->form_id, 'site_id' => $this->a->id]);
    isiSml($draf, 'O1', 'Orang O 1', 'pekerja')->assertForbidden();
});

it('tidak menyimpan hal yang menghubungkan jawaban dengan karyawan', function () {
    isiSml($this->p, 'P1', 'Orang P 1', 'management')->assertOk();
    $c = ResponseContext::query()->firstOrFail();
    expect($c->getAttributes())->toMatchArray(['jabatan' => null, 'jabatan_nama' => null, 'department_id' => null, 'department_name' => null, 'kelompok' => 'management'])
        ->and(Schema::getColumnListing('response_contexts'))->not->toContain('employee_id', 'ip', 'detik')
        ->and(Schema::getColumnListing('participations'))->not->toContain('response_id')
        ->and($this->p->kuesioner->responses()->firstOrFail()->created_at->format('H:i:s'))->toBe('00:00:00');
});

it('menghitung pemenuhan dari daftar hadir, dan tidak menutup link saat target tercapai', function () {
    foreach (range(1, 6) as $n) {
        isiSml($this->p, "O$n", "Orang O $n", 'pekerja')->assertOk();
    }
    isiSml($this->p, 'F1', 'Orang F 1', 'pengawas')->assertOk();
    expect(Pemenuhan::semuaTerpenuhi(Pemenuhan::periode($this->p)))->toBeFalse();
    isiSml($this->p, 'P1', 'Orang P 1', 'management')->assertOk();
    $g = Pemenuhan::periode($this->p);
    expect(Pemenuhan::semuaTerpenuhi($g))->toBeTrue()->and($g[0])->toMatchArray(['karyawan' => 6, 'target' => 6, 'masuk' => 6]);
    karyawan($this->a, 'Operator', 1, 'X');
    isiSml($this->p, 'X1', 'Orang X 1', 'pekerja')->assertOk();
});

it('menandai jawaban seragam atau terlalu cepat tanpa menghapusnya', function () {
    isiSml($this->p, 'O1', 'Orang O 1', 'pekerja', 4)->assertOk();
    isiSml($this->p, 'O2', 'Orang O 2', 'pekerja', null, ['detik' => 20])->assertOk();
    isiSml($this->p, 'O3', 'Orang O 3', 'pekerja')->assertOk();
    expect(ResponseContext::query()->orderBy('response_id')->get()->pluck('tanda')->all())->toBe([['seragam'], ['cepat'], null])->and(ResponseContext::query()->where('sah', true)->count())->toBe(3);
});

it('mengeluarkan jawaban tidak sah dari hitungan dengan alasan tertulis', function () {
    foreach (range(1, 5) as $n) {
        isiSml($this->p, "O$n", "Orang O $n", 'pekerja')->assertOk();
    }
    actingAs(akun(Peran::SuperAdmin));
    $r = $this->p->kuesioner->responses()->firstOrFail();
    livewire(JawabanKuesioner::class, ['record' => $this->p->form_id])->assertCanSeeTableRecords([$r])
        ->callTableAction('tidakSah', $r, ['alasan' => 'Diisi oleh orang lain'])->assertHasNoTableActionErrors();
    expect(ResponseContext::query()->findOrFail($r->id))->sah->toBeFalse()->alasan_tidak_sah->toBe('Diisi oleh orang lain')
        ->and($this->p->catatan()->first()->alasan)->toBe('Diisi oleh orang lain')->and($this->p->kuesioner->responses()->count())->toBe(5);
});

it('membuat link terpisah untuk tiap bentuk kuesioner jika tanpa identitas', function () {
    $k = $this->p->kuesioner;
    $k->tulisBagian('responden', [...$k->isiBagian('responden'), 'kenal' => 'tanpa']);
    $p = periodeSml($this->a);
    expect($p->links->pluck('kelompok')->all())->toBe([['pengawas', 'management'], ['pekerja']]);
    $susunan = new Susunan($p->kuesioner, $p->links[1]);
    expect(array_column($susunan->jabatan, 'nama'))->toBe(['Operator', 'Mekanik']);
});

it('hanya menanyakan indikator yang dinilai pada penilaian sebagian', function () {
    $p = periodeSml($this->a, ['1', '2']);
    $kode = array_map(fn (Pertanyaan $q) => $q->opsi('butir'), (new Susunan($p->kuesioner, $p->links()->firstOrFail()))->pertanyaan);
    expect($kode)->toHaveCount(29)->and($p->butir()->whereIn('id', $kode)->count())->toBe(29);
});

it('menghasilkan satu jawaban saat dua kiriman dengan ID yang sama datang bersamaan', function () {
    $link = $this->p->links()->firstOrFail();
    isiSml($this->p, 'O1', 'Orang O 1', 'pekerja')->assertOk();
    // Kiriman kedua yang lolos pengenalan sebelum yang pertama tersimpan tetap ditolak kunci tabel.
    expect(fn () => app(PenerimaJawaban::class)->terima($link, ['kirim' => (string) Str::uuid(), 'id' => 'O1', 'nama' => 'Orang O 1', 'umum' => [], 'jawab' => []]))->toThrow(KirimanDitolak::class)
        ->and(Participation::query()->insertOrIgnore(['form_id' => $link->form_id, 'employee_id' => Participation::query()->value('employee_id'), 'period_id' => $this->p->id, 'tanggal' => today()]))->toBe(0);
});
