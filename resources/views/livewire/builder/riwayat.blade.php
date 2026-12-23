<ul class="b-riwayat">
    @foreach ($perubahan as $x)
        <li><b>{{ $x->created_at->translatedFormat('j F Y, H.i') }}, {{ $x->user?->name ?? 'akun sudah dihapus' }}</b>
            <p><del>{{ $x->lama }}</del></p><p>{{ $x->baru }}</p></li>
    @endforeach
</ul>
