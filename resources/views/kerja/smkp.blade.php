<x-tata judul="Nilai audit SMKP">
    <a href="{{ route('kerja.periode', $p) }}" class="tautan">{{ $p->nama }}, {{ $p->site->name }}</a>
    <h1>Nilai audit SMKP</h1>
    <p class="mt-3 max-w-[66ch]">Masukkan nilai tiap elemen dari dua audit internal terakhir. Rata-ratanya langsung mengisi skor {{ $elemen->flatten(1)->count() }} item tinjauan dokumen. Item yang skornya sudah diganti assessor tidak tertimpa.</p>
    <form method="post" class="mt-6">@csrf
        <fieldset @disabled(! $ubah)>
            <div class="overflow-x-auto"><table class="tabel smkp">
                <thead><tr><th>Elemen</th><th>Audit terakhir</th><th>Audit sebelumnya</th><th class="max-sm:hidden">Mengisi item</th></tr></thead>
                <tbody>
                    @foreach ($elemen as $sumber => $aturan)
                        @php $kunci = str_replace('.', '_', $sumber) @endphp
                        <tr>
                            <th scope="row"><strong>{{ $sumber }}</strong><span class="block text-[.95rem] text-redup">dari {{ rtrim(rtrim(angka($aturan->first()->maks), '0'), ',') }}</span></th>
                            @foreach (['tahun_1' => 'terakhir', 'tahun_2' => 'sebelumnya'] as $th => $nama)
                                @php $lama = $nilai->get($sumber)?->$th @endphp
                                <td><input class="isian" inputmode="decimal" name="nilai[{{ $kunci }}][{{ $th }}]" aria-label="Elemen {{ $sumber }}, audit {{ $nama }}" value="{{ old("nilai.$kunci.$th", $lama === null ? '' : rtrim(rtrim(angka($lama), '0'), ',')) }}" @error("nilai.$kunci.$th") aria-invalid="true" @enderror></td>
                            @endforeach
                            <td class="text-[.95rem] text-redup max-sm:hidden">{{ $aturan->map(fn ($r) => $r->item->code)->implode(', ') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            <label for="dokumen" class="mt-6 block font-semibold">Laporan audit sebagai bukti</label>
            <select id="dokumen" name="dokumen" class="isian mt-1 max-w-[520px]"><option value="">Pilih dari dokumen yang sudah ada</option>@foreach ($dokumen as $id => $judul)<option value="{{ $id }}" @selected(old('dokumen') == $id)>{{ $judul }}</option>@endforeach</select>
            <p class="mt-1 max-w-[66ch] text-[.95rem] text-redup">Skor 4 dan 5 baru dihitung setelah ada dokumennya. Jika laporannya belum ada di daftar, tambahkan dahulu dari salah satu item di tinjauan dokumen.</p>
            @if ($ubah)<button class="tombol mt-5">Simpan nilai audit</button>@endif
        </fieldset>
    </form>
</x-tata>
