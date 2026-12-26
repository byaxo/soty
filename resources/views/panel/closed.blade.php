<x-layout :title="'Top 5 de '.$period->label()" :songs="$ranking?->songs" :index="($ranking?->winner_position ?? 1) - 1">
    <div class="sheet sheet--read">
        <div class="page-head">
            <h1>Top 5 de {{ $period->label() }}</h1>
            @if ($period->isCurrent(auth()->user()->localNow()))
                <p class="lead">Se abre el {{ $period->opensOn()->translatedFormat('j \d\e F') }}. Tendrás hasta que acabe el {{ $period->lastDay()->day }} para elegir tus cinco canciones del mes.</p>
            @else
                <p class="lead">Este mes ya está cerrado. Así se quedó.</p>
            @endif
        </div>
        @if ($ranking?->songs->isNotEmpty())
            <ol class="tracklist" data-covers>
                @foreach ($ranking->songs as $song)
                    <li>
                        <strong>{{ $song->position }}</strong>
                        <x-cover :song="$song" />
                        <div><strong>{{ $song->title }}</strong>{{ $song->artist }}</div>
                        @if ($song->review)<p class="review">{{ $song->review }}</p>@endif
                    </li>
                @endforeach
            </ol>
            <x-credit :songs="$ranking->songs" />
            @if ($ranking->winner())
                <p class="verdict">Tu {{ $period->winnerName() }} fue <strong>{{ $ranking->winner()->title }}</strong>, de {{ $ranking->winner()->artist }}.@if ($ranking->dedication) «{{ $ranking->dedication }}»@endif</p>
            @endif
        @endif
        <p class="actions">
            @if ($ranking?->isComplete())<a class="button" href="{{ route('rankings.stories', $period->key()) }}">Ver historias</a>@endif
            <a href="{{ route('panel') }}">Volver al panel</a>
        </p>
    </div>
</x-layout>
