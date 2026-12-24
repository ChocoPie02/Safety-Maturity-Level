@use(App\Enums\Metode)
<x-tata :judul="$s->judul()" lebar>
    <x-slot:kepala>@vite('resources/js/kerja.js')</x-slot:kepala>
    <div class="kerja" id="kerja">
        <aside class="daftar">
            <a href="{{ route('kerja.periode', $s->period_id) }}" class="tautan">{{ $s->periode->nama }}, {{ $s->periode->site->name }}</a>
            <h1 class="text-[1.9rem]!">{{ $s->judul() }}</h1>
            <p class="mt-1" id="jumlah"></p>
            <div class="maju"><span id="maju"></span></div>
            <p class="keadaan" id="keadaan" role="status"></p>
            @if ($data['ubah'] || $s->terkirim())
                <details class="umum" @if (! $s->bersama() && ! $s->calibration_id && ! $s->terkirim()) open @endif @if ($s->bersama() || $s->calibration_id) hidden @endif>
                    <summary>Data umum</summary>
                    <form id="umum">
                        <fieldset @disabled(! $data['ubah'])>
                            <label for="tanggal">Tanggal</label><input class="isian" type="date" id="tanggal" name="tanggal" value="{{ $s->tanggal->format('Y-m-d') }}" max="{{ today()->format('Y-m-d') }}">
                            @if ($s->perluLokasi())
                                <label for="lokasi">Lokasi</label><input class="isian" id="lokasi" name="lokasi" value="{{ $s->lokasi }}" maxlength="160" placeholder="Misalnya: Workshop">
                            @endif
                            @if ($s->metode === Metode::Pengujian)
                                <label for="pekerjaan">Pekerjaan yang diuji</label><textarea class="isian" id="pekerjaan" name="pekerjaan" rows="2" maxlength="2000" placeholder="Misalnya: penggantian ban unit angkut">{{ $s->pekerjaan }}</textarea>
                            @endif
                            @if ($s->metode === Metode::Fgd)
                                <label for="peserta">Jumlah peserta</label><input class="isian" type="number" min="1" max="999" inputmode="numeric" id="peserta" name="data_umum[Jumlah peserta]" value="{{ $s->data_umum['Jumlah peserta'] ?? '' }}">
                                <label for="bagian">Departemen peserta</label><input class="isian" id="bagian" name="data_umum[Departemen peserta]" value="{{ $s->data_umum['Departemen peserta'] ?? '' }}" maxlength="160">
                            @endif
                            @foreach ($umum as $u)
                                <label for="u-{{ $u['kunci'] }}">{{ $u['label'] }} narasumber</label>
                                <select class="isian" id="u-{{ $u['kunci'] }}" name="data_umum[{{ $u['label'] }}]"><option value="">Pilih</option>@foreach ($u['pilihan'] as $x)<option @selected(($s->data_umum[$u['label']] ?? null) === $x)>{{ $x }}</option>@endforeach</select>
                            @endforeach
                        </fieldset>
                    </form>
                    @if (in_array($s->metode, [Metode::Fgd, Metode::Wawancara], true))<p class="text-[.95rem] text-redup">Jangan tulis nama peserta di isian mana pun.</p>@endif
                </details>
            @endif
            @if ($s->bersama() && $data['ubah'])
                <details class="umum"><summary>Isi banyak item sekaligus</summary>
                    @if ($s->metode === Metode::Dokumen)<p><a class="tautan" href="{{ route('kerja.smkp', $s->period_id) }}">Masukkan nilai audit SMKP</a></p>@endif
                    @if (\App\Penilaian\TinjauanBersama::periodeLalu($s->periode))
                        <form method="post" action="{{ route('kerja.lalu', $s) }}">@csrf<button class="tautan">Tambahkan dokumen dari periode lalu</button></form>
                    @endif
                    <form method="post" action="{{ route('kerja.na', $s) }}">@csrf
                        <label for="na-parameter">Tandai satu parameter N/A</label>
                        <select class="isian" id="na-parameter" name="parameter" required><option value="">Pilih parameter</option>
                            @foreach (\App\Models\Parameter::query()->whereIn('id', \App\Models\MeasurementItem::query()->whereIn('id', $s->butir()->select('measurement_item_id'))->select('parameter_id'))->orderBy('sort')->get() as $par)<option value="{{ $par->id }}">{{ $par->code }} {{ $par->name }}</option>@endforeach
                        </select>
                        <label for="na-alasan">Alasannya</label><textarea class="isian" id="na-alasan" name="alasan" rows="2" required maxlength="1000" placeholder="Misalnya: tidak ada perusahaan jasa pertambangan di site ini"></textarea>
                        <button class="kedua mt-2 w-full">Tandai N/A</button>
                    </form>
                </details>
            @endif
            <div class="saring" id="saring"></div>
            <ul id="item"></ul>
            @if (! $s->bersama() && ! $s->terkirim() && $data['ubah'])
                <p class="pesan" id="pesan-kirim" role="alert"></p>
                <button type="button" class="tombol w-full" id="kirim">Kirim {{ $s->calibration_id ? 'latihan' : mb_strtolower($s->metode?->getLabel() ?? '') }}</button>
            @elseif ($s->terkirim() && $data['ubah'])
                <p class="mt-4 text-redup">Sudah terkirim {{ $s->dikirim_pada?->translatedFormat('j M Y') }}. Perubahan Anda langsung ikut dihitung dan tercatat, selama periode dibuka.</p>
            @endif
        </aside>
        <section class="rinci" id="rinci" aria-live="off"></section>
    </div>
    <script type="application/json" id="data-kerja">@json($data)</script>
</x-tata>
