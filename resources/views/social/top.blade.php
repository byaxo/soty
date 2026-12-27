@php
    $winner = $ranking->winner();
    $dedication = $mine || $reviews ? $ranking->dedication : null;
@endphp
<x-layout :title="$ranking->label().', de '.$user->name" :songs="$ranking->songs" :index="($ranking->winner_position ?? 1) - 1">
    <div class="sheet">
        <a class="byline" href="{{ $mine ? route('social.profile') : route('social.show', $user) }}"><x-avatar :$user /><span>{{ $mine ? "Tu perfil" : "Perfil de $user->name" }}</span></a>
        <div class="top-page">
            <div>
                <h1>{{ $ranking->label() }}</h1>
                @if ($winner)
                    <p class="lead verdict">{{ $mine ? 'Tu' : 'Su' }} {{ $ranking->period()->winnerName() }} es <strong>{{ $winner->title }}</strong>, de {{ $winner->artist }}.@if ($dedication) «{{ $dedication }}»@endif</p>
                @endif
                <ol class="tracklist" data-covers>
                    @foreach ($ranking->songs as $song)
                        <li>
                            <span class="slot__position">{{ $song->position }}</span>
                            <x-cover :song="$song" />
                            <span><strong>{{ $song->title }}</strong>{{ $song->artist }}</span>
                            @if (($mine || $reviews) && $song->review)<p class="review">{{ $song->review }}</p>@endif
                        </li>
                    @endforeach
                </ol>
                @if ($mine && ! $reviews && ($dedication || $ranking->songs->contains(fn ($song) => filled($song->review))))
                    <p class="hint">Tus reseñas y dedicatorias solo las ves tú. Puedes enseñarlas desde «Editar perfil».</p>
                @endif
                <x-credit :songs="$ranking->songs" />
            </div>
            <canvas class="poster" aria-hidden="true" data-poster="{{ json_encode($ranking->songs->map->card()) }}"></canvas>
        </div>
    </div>
</x-layout>
