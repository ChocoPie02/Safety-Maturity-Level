<x-filament-widgets::widget>
    <section class="b-kotak">
        <header><h3>Perlu dinilai lagi</h3><a class="fi-link" href="{{ App\Filament\Resources\PeriodeResource::getUrl('create') }}">Buat periode</a></header>
        @foreach ($site as $s)
            <div class="b-butir"><h4>{{ $s['site'] }}</h4>@foreach ($s['alasan'] as $a)<p class="b-kecil">{{ $a }}</p>@endforeach</div>
        @endforeach
    </section>
</x-filament-widgets::widget>
