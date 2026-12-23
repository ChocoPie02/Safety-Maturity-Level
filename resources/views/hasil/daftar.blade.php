<x-tata judul="Dashboard">
    <h1>Dashboard</h1>
    @if ($modul->isEmpty())
        <p class="mt-3 max-w-[62ch]">Akun Anda belum diberi akses ke dashboard mana pun. Minta akses ke admin site Anda.</p>
    @else
        <ul class="mt-6 border-t border-garis">
            @foreach ($modul as $m)
                <li><a href="{{ route('hasil.modul', $m) }}" class="flex min-h-[64px] items-center border-b border-garis px-3.5 font-rambu text-[1.35rem] font-semibold hover:bg-abu">{{ $m->name }}</a></li>
            @endforeach
        </ul>
    @endif
</x-tata>
