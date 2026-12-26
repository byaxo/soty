@php
    $top = collect($current)->map(fn ($entry) => $entry[1])->first(fn ($ranking) => $ranking?->songs->isNotEmpty());
@endphp
<x-layout title="Panel" :songs="$top?->songs" :index="($top?->winner_position ?? 1) - 1">
    <div class="sheet">
        <div class="page-head">
            <h1>Los tops de {{ auth()->user()->name }}</h1>
            <p>Hoy es {{ $now->translatedFormat('l, j \d\e F') }}.</p>
        </div>
        <div class="board">
            @foreach ($current as [$period, $ranking])
                @php $open = $period->isOpen($now); $complete = $ranking?->isComplete(); @endphp
                <section class="period">
                    <h2>Top 5 de {{ $period->isMonthly() ? $period->monthName() : $period->label() }}</h2>
                    @if (! $open && ! $ranking)
                        <canvas class="poster" aria-hidden="true" data-block="{{ $period->opensOn()->day }} {{ $period->lastDay()->day }}"></canvas>
                    @else
                        <canvas class="poster" aria-hidden="true" data-poster="{{ json_encode(array_map(fn ($position) => $ranking?->songs->firstWhere('position', $position)?->card(), range(1, 5))) }}"></canvas>
                        <ol class="sr-only">@foreach ($ranking?->songs ?? [] as $song)<li>{{ $song->title }}, de {{ $song->artist }}</li>@endforeach</ol>
                    @endif
                    @if ($ranking)<x-credit :songs="$ranking->songs" />@endif
                    <p>
                        @if ($ranking?->winner())
                            Tu {{ $period->winnerName() }} es <strong>{{ $ranking->winner()->title }}</strong>, de {{ $ranking->winner()->artist }}.
                        @elseif ($complete)
                            Top 5 completo. Falta elegir tu {{ $period->winnerName() }}.
                        @elseif (! $open)
                            Se abre el {{ $period->opensOn()->translatedFormat('j \d\e F') }} y se cierra cuando acabe el {{ $period->lastDay()->day }}.
                        @elseif ($ranking)
                            Llevas {{ $ranking->songs->count() }} de 5 canciones.
                        @elseif ($period->isMonthly())
                            Está abierto hasta que acabe el {{ $period->lastDay()->day }}. Elige tus cinco canciones del mes.
                        @else
                            Empieza por la canción que más has repetido.
                        @endif
                    </p>
                    <div class="actions">
                        @if ($complete)
                            @if ($open && ! $ranking->winner())
                                <a class="button" href="{{ route('rankings.winner', $period->key()) }}">Elegir {{ $period->winnerName() }}</a>
                            @else
                                <a class="button" href="{{ route('rankings.stories', $period->key()) }}">Ver historias</a>
                            @endif
                            @if ($open)<a class="button button--quiet" href="{{ route('rankings.edit', $period->key()) }}">Editar top 5</a>@endif
                        @elseif ($open)
                            <a class="button" href="{{ route('rankings.edit', $period->key()) }}">{{ $ranking ? 'Seguir con el top 5' : 'Crear top 5' }}</a>
                        @endif
                    </div>
                </section>
            @endforeach
        </div>
        @if ($archive->isNotEmpty())
            <section class="past">
                <h2>Anteriores</h2>
                <p>Todo lo que has ido guardando, año a año.</p>
                @foreach ($archive as $year => $rankings)
                    <h3 id="de-{{ $year }}">{{ $year }}</h3>
                    <ul class="archive" aria-labelledby="de-{{ $year }}">
                        @foreach ($rankings as $ranking)
                            @php $period = $ranking->period(); @endphp
                            <li>
                                <strong>{{ $period->isMonthly() ? Str::ucfirst($period->monthName()) : 'Todo el año' }}</strong>
                                <p>
                                    @if ($ranking->winner())
                                        Ganó <b>{{ $ranking->winner()->title }}</b>, de {{ $ranking->winner()->artist }}.
                                    @elseif ($ranking->isComplete())
                                        Sin {{ $period->winnerName() }}.
                                    @else
                                        {{ $ranking->songs->count() }} de 5 canciones.
                                    @endif
                                </p>
                                <div class="archive__links">
                                    <a href="{{ route('rankings.edit', $period->key()) }}">{{ $period->isOpen($now) ? 'Editar top 5' : 'Ver top 5' }}<span class="sr-only"> de {{ $period->label() }}</span></a>
                                    @if ($ranking->isComplete())<a href="{{ route('rankings.stories', $period->key()) }}">Ver historias<span class="sr-only"> de {{ $period->label() }}</span></a>@endif
                                </div>
                                <div class="covers" data-covers>@foreach ($ranking->songs as $song)<x-cover :song="$song" />@endforeach</div>
                                <x-credit :songs="$ranking->songs" />
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </section>
        @endif
    </div>
</x-layout>
