<x-tata judul="Masuk" tamu>
    <div class="mx-auto max-w-[484px] pt-[4vh]">
        <h1>Masuk ke {{ \App\Support\Pengaturan::ambil('nama_aplikasi') }}</h1>
        <p class="mt-3">Halaman ini untuk tim HSE. Jika Anda ingin mengisi kuesioner, pakai link atau QR dari tim HSE di site Anda.</p>
        <form method="post" action="{{ route('masuk') }}" class="mt-6">
            @csrf
            <label for="email" class="mb-1 block font-semibold">Email</label>
            <input id="email" name="email" type="email" class="isian" value="{{ old('email') }}" autocomplete="username" required autofocus
                @if ($errors->any()) aria-invalid="true" aria-describedby="pesan" @endif>
            <label for="password" class="mt-4 mb-1 block font-semibold">Kata sandi</label>
            <input id="password" name="password" type="password" class="isian" autocomplete="current-password" required>
            <label class="mt-3 flex min-h-11 items-center gap-3"><input type="checkbox" name="ingat" value="1" class="size-5 accent-tua2"> Tetap masuk di perangkat ini</label>
            @if ($errors->any())
                <p id="pesan" role="alert" class="mt-2 font-semibold text-bahaya">{{ $errors->first() }}</p>
            @endif
            <button class="tombol mt-4 w-full">Masuk</button>
        </form>
        <p class="mt-4 text-[.95rem] text-redup">Lupa kata sandi atau belum punya akun? Hubungi admin site Anda.</p>
    </div>
</x-tata>
