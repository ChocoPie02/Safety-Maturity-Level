<x-tata judul="Cara menghitung skor">
    <a href="{{ route('standar') }}" class="inline-flex min-h-9 items-center text-tua2 underline">Standar penilaian SML</a>
    <h1>Cara menghitung skor</h1>
    <div class="mt-6 max-w-[70ch] space-y-8">
        <ol class="list-decimal space-y-3 pl-6">
            <li><strong>Rata-rata tiap metode.</strong> Semua skor 1 sampai 5 untuk satu item dan satu metode dirata-ratakan.</li>
            <li><strong>Capaian item.</strong> Rata-rata tiap metode dijumlahkan, lalu dibagi 5 kali jumlah metode yang punya skor. Contoh: kuesioner 4 dan tinjauan dokumen 2 menghasilkan 6 / 10 = 60%.</li>
            <li><strong>Capaian parameter.</strong> Rata-rata capaian item di parameter itu, lalu dikali bobotnya.</li>
            <li><strong>Skor.</strong> Jumlah nilai semua parameter dibagi jumlah bobot parameter yang punya skor.</li>
        </ol>
        <section>
            <h2 class="text-2xl">Kategori</h2>
            <p class="mt-2">Ditentukan dari persentase yang sudah dibulatkan dua angka di belakang koma.</p>
            <dl class="mt-3 border-t border-garis">
                @foreach (\App\Skor\MaturityLevel::cases() as $l)
                    <div class="grid grid-cols-[150px_1fr] border-b border-garis py-2"><dt class="flex items-center gap-2 font-semibold"><span class="size-3.5 rounded-sm" style="background:{{ $l->warna() }}"></span>{{ $l->name }}</dt><dd>{{ $l->batas() }}</dd></div>
                @endforeach
            </dl>
        </section>
        <section>
            <h2 class="text-2xl">N/A dan butir yang belum diisi</h2>
            <p class="mt-2">N/A berarti item memang tidak berlaku di site itu, dan harus disertai alasan. Butir N/A tidak ikut dihitung. Jika seluruh parameter N/A, bobotnya dikeluarkan.</p>
            <p class="mt-2">Butir yang belum diisi juga tidak ikut dihitung, tetapi dicatat sebagai kekurangan. Selama masih ada yang kosong, skornya diberi tanda sementara.</p>
        </section>
        <section>
            <h2 class="text-2xl">Mengapa bisa berbeda dari Excel lama</h2>
            <p class="mt-2">Lembar Resume menghitung butir N/A dan kosong sebagai nilai maksimum yang tidak tercapai, jadi skornya lebih rendah. Lembar hasil keseluruhan mengambil rata-rata per metode langsung di tingkat parameter, bukan per item, jadi item yang dinilai banyak orang lebih menentukan.</p>
            <p class="mt-2">Aplikasi ini memakai satu cara hitung untuk semua layar dan laporan.</p>
        </section>
    </div>
</x-tata>
