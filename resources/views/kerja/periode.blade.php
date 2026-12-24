@use(App\Enums\Metode)
@use(App\Enums\KelompokSasaran)
@use(App\Penilaian\Isian)
<x-tata :judul="$p->nama">
    <a href="{{ route('kerja') }}" class="tautan">Semua periode</a>
    <h1>{{ $p->nama }}</h1>
    <p class="mt-2 text-redup">{{ $p->site->name }}, {{ $p->mulai->translatedFormat('j M Y') }} sampai {{ $p->selesai->translatedFormat('j M Y') }}. {{ $p->status->getLabel() }}.</p>

    <h2 class="mt-9 text-2xl">Mulai menilai</h2>
    <p class="mt-1 max-w-[66ch] text-redup">Angkanya adalah jumlah item yang sudah punya skor dari isian yang terkirim.</p>
    <div class="mt-4 border-t border-garis">
        @foreach ($pilihan as $m => $kelompok)
            @php $m = Metode::from($m) @endphp
            <section class="grid gap-x-6 border-b border-garis py-3.5 sm:grid-cols-[210px_1fr]">
                <h3 class="pt-2 font-rambu text-[1.25rem] font-semibold">{{ $m->getLabel() }}</h3>
                <div class="flex flex-wrap gap-2.5">
                    @foreach ($kelompok as $k)
                        <form method="post" action="{{ route('kerja.mulai', $p) }}" class="max-sm:w-full">@csrf
                            <input type="hidden" name="metode" value="{{ $m->value }}"><input type="hidden" name="kelompok" value="{{ $k['kelompok']->value }}">
                            <button class="pilih-metode" @disabled(! $bisaIsi)>
                                <strong>{{ $k['kelompok'] === KelompokSasaran::Umum ? (in_array($m, Isian::BERSAMA, true) ? 'Buka tinjauan bersama' : 'Isi baru') : $k['kelompok']->getLabel() }}</strong>
                                <span>{{ $k['terisi'] }} dari {{ $k['total'] }} item</span>
                            </button>
                        </form>
                    @endforeach
                    @if ($m === Metode::Dokumen)<a class="pilih-metode" href="{{ route('kerja.smkp', $p) }}"><strong>Nilai audit SMKP</strong><span>Mengisi 27 item sekaligus</span></a>@endif
                </div>
            </section>
        @endforeach
    </div>
    @unless ($bisaIsi)<p class="mt-3 text-redup">Periode ini tidak sedang dibuka, jadi isiannya hanya bisa dibaca.</p>@endunless

    @if ($isian->isNotEmpty())
        <h2 class="mt-10 text-2xl">Isian</h2>
        <ul class="mt-3 border-t border-garis">
            @foreach ($isian as $s)
                <li class="flex flex-wrap items-center gap-x-4 border-b border-garis hover:bg-abu">
                    <a href="{{ route('kerja.isian', $s) }}" class="min-w-0 flex-1 px-3.5 py-3">
                        <strong class="font-semibold">{{ $s->judul() }}</strong>@unless ($s->terkirim()) <span class="cap">Draf</span>@endunless
                        <span class="block text-[.95rem] text-redup">{{ $s->tanggal->translatedFormat('j M Y') }}{{ $s->lokasi ? ", $s->lokasi" : '' }}, {{ $s->user->name }}. {{ $s->skor_count }} item dinilai.</span>
                    </a>
                    @if (! $s->terkirim() && $bisaIsi)
                        <details class="hapus-draf px-3.5"><summary class="tautan cursor-pointer">Hapus</summary>
                            <form method="post" action="{{ route('kerja.isian', $s) }}">@csrf @method('delete')<button class="min-h-11 font-semibold text-bahaya underline">Ya, hapus draf ini</button></form>
                        </details>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    @if ($latihan->isNotEmpty())
        <h2 class="mt-10 text-2xl">Latihan menyamakan persepsi</h2>
        <ul class="mt-3 border-t border-garis">
            @foreach ($latihan as $l)
                <li><a href="{{ route('kerja.latihan', $l) }}" class="block border-b border-garis px-3.5 py-3 hover:bg-abu"><strong class="font-semibold">{{ $l->nama }}</strong>
                    <span class="block text-[.95rem] text-redup">{{ $l->a->name }} dan {{ $l->b->name }}, {{ count($l->butir) }} butir. {{ $l->selesai() ? 'Hasilnya bisa dibandingkan.' : 'Menunggu keduanya mengirim.' }}</span></a></li>
            @endforeach
        </ul>
    @endif

    @if ($periksa)
        <h2 class="mt-10 text-2xl">Pastikan di lapangan</h2>
        <p class="mt-1 max-w-[66ch] text-redup">Disusun dari tinjauan dokumen: bukti yang lemah, dokumen yang habis masa berlakunya, atau skor yang jauh berbeda dari kuesioner.</p>
        <ul class="mt-3 border-t border-garis">
            @foreach ($periksa as $x)
                <li class="grid gap-x-4 border-b border-garis px-3.5 py-3 sm:grid-cols-[1fr_1fr]"><span><strong class="font-semibold">{{ $x['kode'] }}</strong> {{ $x['nama'] }}</span><span class="text-redup">Skor dokumen {{ $x['skor'] }}. {{ implode(' ', $x['sebab']) }}</span></li>
            @endforeach
        </ul>
    @endif
</x-tata>
