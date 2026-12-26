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
            <p class="lead">En el móvil, pulsa «Subir a story» en la que quieras y se abre Instagram. En el ordenador, descarga la imagen y súbela desde la app.</p>
            <x-app-offer />
        </div>
        <div class="story-pair" data-stories="{{ json_encode($story) }}" data-owner="{{ auth()->id() }}">
            <x-story kind="top" title="Tu top 5" :filename="'soty-top5-'.$period->key().'.png'" />
            @if ($ranking->winner())
                <x-story kind="winner" :title="'Tu '.$period->winnerName()" :filename="($period->isMonthly() ? 'sotm' : 'soty').'-'.$period->key().'.png'" />
            @else
            <figure>
                <h2>Tu {{ $period->winnerName() }}</h2>
                @if ($period->isOpen(auth()->user()->localNow()))
                    <div class="story placeholder">
                        <p>Elige tu {{ $period->winnerName() }} y aquí tendrás su historia.</p>
                        <a class="button" href="{{ route('rankings.winner', $period->key()) }}">Elegir canción</a>
                    </div>
                @else
                    <div class="story placeholder"><p>No elegiste {{ $period->winnerName() }} antes del cierre.</p></div>
                @endif
            </figure>
            @endif
        </div>
        <x-credit :songs="$ranking->songs" />
    </div>
    <x-story-editor />
</x-layout>
