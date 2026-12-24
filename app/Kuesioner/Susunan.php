<?php

namespace App\Kuesioner;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Kuesioner;
use App\Models\Pertanyaan;
use App\Models\ShareLink;

/** Isi kuesioner yang dilihat responden, dan aturan pertanyaan mana yang muncul. */
class Susunan
{
    /** @var list<array{kunci: string, label: string, pilihan: list<string>}> */
    public readonly array $umum;

    /** @var array<string, array{kunci: string, nama: string, kelompok: string, position_ids: list<int>}> */
    public readonly array $jabatan;

    /** @var list<Pertanyaan> */
    public readonly array $pertanyaan;

    public function __construct(public readonly Kuesioner $kuesioner, ?ShareLink $link = null)
    {
        $responden = $kuesioner->isiBagian('responden') ?? [];
        $this->umum = array_values(array_map(
            fn (array $u) => ['kunci' => $u['kunci'], 'label' => $u['label'], 'pilihan' => array_values($u['pilihan'])],
            array_filter($responden['umum'] ?? [], fn (array $u) => $u['aktif'] && $u['pilihan']),
        ));
        $this->jabatan = array_filter(array_column($kuesioner->isiBagian('jabatan')['jabatan'] ?? [], null, 'kunci'), fn (array $j) => ! $link?->kelompok || in_array($j['kelompok'], $link->kelompok, true));
        // Penilaian sebagian hanya menanyakan butir dari indikator yang dinilai.
        $butir = $link?->periode?->butir()->pluck('id')->flip();
        $this->pertanyaan = array_values($kuesioner->pertanyaan()->filter(fn (Pertanyaan $p) => $p->opsi('is_active', true) && (! $butir || ! $p->opsi('butir') || $butir->has($p->opsi('butir'))))->all());
    }

    /** @return array{kunci: string, nama: string, kelompok: string, position_ids: list<int>}|null */
    public function jabatanUntuk(Employee $orang): ?array
    {
        return array_find($this->jabatan, fn (array $j) => in_array($orang->position_id, $j['position_ids']));
    }

    /**
     * Pertanyaan yang berlaku untuk kelompok dan jawaban ini. Layar responden memakai aturan yang sama di isi.js.
     *
     * @param  array<string, mixed>  $jawaban
     * @return list<Pertanyaan>
     */
    public function yangMuncul(?string $kelompok, array $jawaban): array
    {
        $muncul = [];
        foreach ($this->pertanyaan as $p) {
            $untuk = fn (?array $kel): bool => ! $this->jabatan || ! $kel || in_array($kelompok, $kel, true);
            $syarat = $p->opsi('syarat');
            $cocok = ! $syarat || (isset($muncul[$syarat['kunci']]) && array_intersect(
                array_map(strval(...), array_filter((array) ($jawaban[$syarat['kunci']] ?? []), is_scalar(...))), $syarat['nilai'],
            ));
            if ($untuk($p->section->options['kelompok'] ?? null) && $untuk($p->opsi('kelompok')) && $cocok) {
                $muncul[$p->kunci()] = $p;
            }
        }

        return array_values($muncul);
    }

    /** @return array<string, mixed> */
    public function untukLayar(?ShareLink $link): array
    {
        $kenal = $this->kuesioner->punyaIdentitas();

        return [
            'judul' => $this->kuesioner->name,
            'keterangan' => $this->kuesioner->description,
            'tempat' => $link?->tempat() ?? 'Pratinjau',
            'pratinjau' => ! $link,
            'kenal' => $kenal,
            // Dengan identitas, departemen diambil dari daftar karyawan.
            'departemen' => $kenal || $link?->department_id ? [] : $this->departemen($link),
            'jabatan' => array_map(fn (array $j) => ['kunci' => $j['kunci'], 'nama' => $j['nama'], 'kelompok' => $j['kelompok']], array_values($this->jabatan)),
            'umum' => $this->umum,
            'tanya' => array_map(fn (Pertanyaan $p) => [
                'kunci' => $p->kunci(),
                'bagian' => $p->section->name,
                'teks' => $p->name,
                'keterangan' => $p->description,
                'jenis' => $p->type,
                'wajib' => (bool) $p->opsi('is_required', true),
                'pilihan' => array_map(fn (string $l, string|int $n) => ['nilai' => (string) $n, 'label' => $l], $p->pilihan(), array_keys($p->pilihan())),
                'min' => $p->opsi('min'),
                'maks' => $p->opsi('maks'),
                'syarat' => $p->opsi('syarat'),
                'kelompok' => array_values(array_filter([$p->section->options['kelompok'] ?? [], $p->opsi('kelompok', [])])),
            ], $this->pertanyaan),
        ];
    }

    /** @return list<array{id: int, nama: string}> */
    private function departemen(?ShareLink $link): array
    {
        $q = Department::query()->where('is_active', true)->orderBy('name');
        $diSite = $link ? (clone $q)->whereHas('sites', fn ($q) => $q->whereKey($link->site_id))->get() : null;

        // Site yang belum dipasangkan dengan departemen memakai seluruh daftar.
        return ($diSite?->isNotEmpty() ? $diSite : $q->get())->map(fn (Department $d) => ['id' => $d->id, 'nama' => $d->name])->values()->all();
    }
}
