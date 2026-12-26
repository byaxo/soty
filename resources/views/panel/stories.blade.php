@php
    $story = [
        'name' => auth()->user()->name,
        'period' => ['short' => $period->isMonthly() ? $period->monthName() : $period->label()],
        'winner' => $ranking->winner_position,
        'dedication' => $ranking->dedication,
        'songs' => $ranking->songs->map->card(),
    ];
@endphp
<x-layout title="Tus historias" :songs="$ranking?->songs" :index="($ranking?->winner_position ?? 1) - 1">
    <div class="sheet">
        <x-steps :period="$period" :ranking="$ranking" :step="3" />
        <div class="page-head">
            <h1>Tus historias</h1>
            <p class="lead">En el móvil, pulsa Compartir y elige Instagram. En el ordenador, descarga la imagen y súbela desde la app.</p>
        </div>
        <div class="story-pair" data-stories="{{ json_encode($story) }}">
            <figure>
                <h2>Tu top 5</h2>
                <canvas class="story" data-story="top" data-filename="soty-top5-{{ $period->key() }}.png" role="img" aria-label="Historia con tu top 5 de {{ $period->label() }}"></canvas>
                <div class="actions">
                    <button class="button" type="button" data-share hidden>Compartir</button>
                    <button class="button button--quiet" type="button" data-download disabled>Descargar</button>
                </div>
            </figure>
            <figure>
                <h2>Tu {{ $period->winnerName() }}</h2>
                @if ($ranking->winner())
                    <canvas class="story" data-story="winner" data-filename="{{ $period->isMonthly() ? 'sotm' : 'soty' }}-{{ $period->key() }}.png" role="img" aria-label="Historia con tu {{ $period->winnerName() }}: {{ $ranking->winner()->title }}, de {{ $ranking->winner()->artist }}"></canvas>
                    <div class="actions">
                        <button class="button" type="button" data-share hidden>Compartir</button>
                        <button class="button button--quiet" type="button" data-download disabled>Descargar</button>
                    </div>
                @elseif ($period->isOpen(auth()->user()->localNow()))
                    <div class="story placeholder">
                        <p>Elige tu {{ $period->winnerName() }} y aquí tendrás su historia.</p>
                        <a class="button" href="{{ route('rankings.winner', $period->key()) }}">Elegir canción</a>
                    </div>
                @else
                    <div class="story placeholder"><p>No elegiste {{ $period->winnerName() }} antes del cierre.</p></div>
                @endif
            </figure>
        </div>
        <x-credit :songs="$ranking->songs" />
    </div>
</x-layout>
