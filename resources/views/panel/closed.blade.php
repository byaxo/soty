<x-layout :title="'Top 5 de '.$period->label()">
    <div class="sheet sheet--read">
        <div class="page-head">
            <h1>Top 5 de {{ $period->label() }}</h1>
            <p class="lead">Se abre el {{ $period->opensOn()->translatedFormat('j \d\e F \d\e Y') }}. Desde ese día podrás elegir tus cinco canciones.</p>
        </div>
        <p class="actions"><a class="button" href="{{ route('calendar', $period->year) }}">Ver calendario</a></p>
    </div>
</x-layout>
