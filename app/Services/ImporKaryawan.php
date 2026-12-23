<?php

namespace App\Services;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\CSV\Reader as PembacaCsv;
use OpenSpout\Reader\XLSX\Reader as PembacaXlsx;
use Throwable;

/** Membaca daftar karyawan dari Excel atau CSV. Jika ada satu baris yang salah, tidak ada yang disimpan. */
class ImporKaryawan
{
    public const KOLOM = ['id', 'nama', 'jabatan', 'departemen', 'site'];

    private const MAKS_BARIS = 20000;

    /** @var list<string> */
    public array $galat = [];

    public int $baru = 0;

    public int $diperbarui = 0;

    public function __construct(private readonly User $oleh, private readonly bool $buatYangBelumAda = false) {}

    public function jalankan(string $berkas, string $jenis): bool
    {
        try {
            $baris = $this->baca($berkas, $jenis);
        } catch (Throwable $e) {
            report($e);
            $this->galat[] = 'Berkas tidak bisa dibaca. Pastikan bentuknya .xlsx atau .csv dan tidak dikunci kata sandi.';
        }

        if ($this->galat || ! isset($baris)) {
            return false;
        }
        if (! $baris) {
            $this->galat[] = 'Tidak ada baris karyawan di berkas ini.';

            return false;
        }

        DB::beginTransaction();
        try {
            $this->simpan($baris);
            $this->galat ? DB::rollBack() : DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return ! $this->galat;
    }

    /** @return array<int, array<string, string>> nomor baris di Excel => isi */
    private function baca(string $berkas, string $jenis): array
    {
        $pembaca = $jenis === 'csv' ? new PembacaCsv : new PembacaXlsx;
        $pembaca->open($berkas);
        $hasil = [];
        $letak = null;

        try {
            foreach ($pembaca->getSheetIterator() as $lembar) {
                foreach ($lembar->getRowIterator() as $no => $row) {
                    $isi = $this->isiBaris($row);
                    if ($letak === null) {
                        $kepala = array_map(fn (string $x) => Str::lower($x), $isi);
                        $letak = array_intersect(array_flip($kepala), array_keys($kepala));
                        $kurang = array_diff(self::KOLOM, $kepala);
                        if ($kurang) {
                            $this->galat[] = 'Kolom ini tidak ada di baris pertama: '.implode(', ', array_map(Str::ucfirst(...), $kurang)).'.';

                            return [];
                        }

                        continue;
                    }
                    if (implode('', $isi) === '') {
                        continue;
                    }
                    if (count($hasil) >= self::MAKS_BARIS) {
                        $this->galat[] = 'Paling banyak '.self::MAKS_BARIS.' baris per berkas.';

                        return [];
                    }
                    foreach (self::KOLOM as $kolom) {
                        $hasil[$no][$kolom] = $isi[$letak[$kolom]] ?? '';
                    }
                }
                break; // hanya lembar pertama
            }
        } finally {
            $pembaca->close();
        }

        return $hasil;
    }

    /** @return list<string> */
    private function isiBaris(Row $row): array
    {
        return array_map(fn (mixed $x): string => is_scalar($x) ? Str::squish((string) $x) : '', $row->toArray());
    }

    /** @param array<int, array<string, string>> $baris */
    private function simpan(array $baris): void
    {
        $kunci = fn (string $x): string => Str::lower($x);
        $data = [
            'jabatan' => Position::query()->pluck('id', 'name')->mapWithKeys(fn ($id, $n) => [$kunci($n) => $id])->all(),
            'departemen' => Department::query()->pluck('id', 'name')->mapWithKeys(fn ($id, $n) => [$kunci($n) => $id])->all(),
            'site' => Site::query()->pluck('id', 'name')->mapWithKeys(fn ($id, $n) => [$kunci($n) => $id])->all(),
        ];
        $ada = collect(array_chunk(array_column($baris, 'id'), 1000))
            ->flatMap(fn (array $x) => Employee::query()->whereIn('employee_no', $x)->pluck('site_id', 'employee_no')->mapWithKeys(fn ($s, $no) => ['#'.$kunci((string) $no) => $s]));
        $terlihat = [];
        $simpan = [];

        foreach ($baris as $no => $b) {
            $kosong = array_filter(self::KOLOM, fn (string $k) => $b[$k] === '');
            if ($kosong) {
                $this->galat[] = "Baris $no: ".implode(', ', array_map(Str::ucfirst(...), $kosong)).' kosong.';

                continue;
            }
            if (Str::length($b['id']) > 30 || Str::length($b['nama']) > 255) {
                $this->galat[] = "Baris $no: ID paling panjang 30 karakter dan nama 255 karakter.";

                continue;
            }
            $idKunci = '#'.$kunci($b['id']);
            if (isset($terlihat[$idKunci])) {
                $this->galat[] = "Baris $no: ID {$b['id']} sudah ada di baris {$terlihat[$idKunci]}.";

                continue;
            }
            $terlihat[$idKunci] = $no;

            $site = $data['site'][$kunci($b['site'])] ?? null;
            if (! $site || (! $this->oleh->adminPusat() && $site !== $this->oleh->site_id)) {
                $this->galat[] = "Baris $no: site \"{$b['site']}\" tidak ada di daftar site Anda.";

                continue;
            }
            if (! $this->oleh->adminPusat() && $ada->has($idKunci) && $ada[$idKunci] !== $this->oleh->site_id) {
                $this->galat[] = "Baris $no: ID {$b['id']} tidak bisa dipakai. Hubungi admin pusat.";

                continue;
            }
            foreach (['jabatan' => Position::class, 'departemen' => Department::class] as $kolom => $model) {
                $k = $kunci($b[$kolom]);
                if (isset($data[$kolom][$k])) {
                    continue;
                }
                if ($this->buatYangBelumAda && $this->oleh->adminPusat() && Str::length($b[$kolom]) <= 255) {
                    $data[$kolom][$k] = $model::query()->create(['name' => $b[$kolom]])->id;
                } else {
                    $this->galat[] = "Baris $no: $kolom \"{$b[$kolom]}\" belum ada di data master.";
                }
            }
            if ($this->galat) {
                continue;
            }

            $ada->has($idKunci) ? $this->diperbarui++ : $this->baru++;
            $simpan[] = [
                'employee_no' => $b['id'], 'name' => $b['nama'], 'site_id' => $site, 'is_active' => true,
                'position_id' => $data['jabatan'][$kunci($b['jabatan'])], 'department_id' => $data['departemen'][$kunci($b['departemen'])],
            ];
        }

        if (! $this->galat) {
            foreach (array_chunk($simpan, 500) as $x) {
                Employee::query()->upsert($x, ['employee_no'], ['name', 'site_id', 'position_id', 'department_id', 'is_active']);
            }
        }
    }
}
