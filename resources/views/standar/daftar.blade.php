<x-tata judul="Standar penilaian">
    <h1>Standar penilaian SML</h1>
    <p class="mt-3"><a href="{{ route('standar.hitungan') }}" class="inline-flex min-h-11 items-center text-tua2 underline">Cara menghitung skor</a></p>
    <form method="get" class="mt-6 grid gap-3 sm:grid-cols-[1fr_240px_auto] sm:items-end">
        <div>
            <label for="cari" class="mb-1 block font-semibold">Cari kode atau nama item</label>
            <input id="cari" name="cari" type="search" class="isian" value="{{ $cari }}" maxlength="100" placeholder="Misalnya 4.3.1">
        </div>
        <div>
            <label for="metode" class="mb-1 block font-semibold">Dinilai lewat</label>
            <select id="metode" name="metode" class="isian">
                <option value="">Semua cara</option>
                @foreach (\App\Enums\Metode::cases() as $m)<option value="{{ $m->value }}" @selected($m === $metode)>{{ $m->getLabel() }}</option>@endforeach
            </select>
        </div>
        <button class="tombol">Cari</button>
    </form>

    <p class="mt-5 text-redup">{{ $item->total() }} item</p>
    <div class="mt-2 border-t border-garis">
        @forelse ($item as $i)
            <details class="border-b border-garis">
                <summary class="min-h-[60px] cursor-pointer px-3.5 py-3 hover:bg-abu">
                    <strong class="font-semibold">{{ $i->code }} {{ $i->name }}</strong>
                    <span class="block text-[.95rem] text-redup">{{ $i->methods->map(fn ($b) => $b->judul())->implode(', ') }}</span>
                </summary>
                <dl class="px-3.5 pb-4">
                    @foreach ($i->rubrik() as $n => $isi)
                        <div class="grid gap-x-4 border-t border-garis py-2.5 sm:grid-cols-[130px_1fr]"><dt class="font-semibold">{{ $n }} {{ \App\Skor\MaturityLevel::from($n)->name }}</dt><dd class="whitespace-pre-line">{{ $isi }}</dd></div>
                    @endforeach
                    @if ($i->dokumen)
                        <div class="grid gap-x-4 border-t border-garis py-2.5 sm:grid-cols-[130px_1fr]"><dt class="font-semibold">Dokumen</dt><dd class="whitespace-pre-line">{{ $i->dokumen }}</dd></div>
                    @endif
                    @foreach ($i->methods->whereNotNull('pertanyaan') as $b)
                        <div class="grid gap-x-4 border-t border-garis py-2.5 sm:grid-cols-[130px_1fr]"><dt class="font-semibold">{{ $b->judul() }}</dt><dd class="whitespace-pre-line">{{ $b->pertanyaan }}</dd></div>
                    @endforeach
                </dl>
            </details>
        @empty
            <p class="py-6">Tidak ada item yang cocok. Coba kata lain atau pilih semua cara.</p>
        @endforelse
    </div>
    @if ($item->hasPages())
        <nav aria-label="Halaman" class="mt-5 flex items-center gap-5">
            @if ($item->previousPageUrl())<a class="inline-flex min-h-11 items-center text-tua2 underline" href="{{ $item->previousPageUrl() }}">Sebelumnya</a>@endif
            <span>Halaman {{ $item->currentPage() }} dari {{ $item->lastPage() }}</span>
            @if ($item->nextPageUrl())<a class="inline-flex min-h-11 items-center text-tua2 underline" href="{{ $item->nextPageUrl() }}">Berikutnya</a>@endif
        </nav>
    @endif
</x-tata>
