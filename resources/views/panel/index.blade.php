<x-layout title="Panel">
    <div class="wrap page">
        <h1>Hola, {{ auth()->user()->name }}</h1>
        <div class="periods">
            @foreach ($current as [$period, $ranking])
                @php $open = $period->isOpen($now); $complete = $ranking?->isComplete(); @endphp
                <section @class(['period', $period->isMonthly() ? 'period--month' : 'period--year'])>
                    <h2>Top 5 de {{ $period->isMonthly() ? $period->monthName() : $period->label() }}</h2>
                    <div class="discs" data-disc-group>
                        @foreach (range(1, 5) as $position)
                            <x-disc :song="$ranking?->songs->firstWhere('position', $position)" />
                        @endforeach
                    </div>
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
            <section class="page">
                <h2>Anteriores</h2>
                <ul class="archive">
                    @foreach ($archive as $key => $ranking)
                        <li>
                            <strong>{{ Str::ucfirst($ranking->period()->label()) }}</strong>
                            <div class="discs" data-disc-group>@foreach ($ranking->songs as $song)<x-disc :song="$song" />@endforeach</div>
                            <a href="{{ $ranking->isComplete() ? route('rankings.stories', $key) : route('rankings.edit', $key) }}">{{ $ranking->isComplete() ? 'Ver historias' : 'Ver ranking' }}<span class="sr-only"> de {{ $ranking->period()->label() }}</span></a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-layout>
