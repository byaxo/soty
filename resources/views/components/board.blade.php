@props(['leaders', 'people', 'open', 'winners', 'latest'])
{{-- La clasificación. Los tres primeros van subidos a su pila de tops: un lomo por cada uno. --}}
@php $most = max(1, (int) $leaders->max('tops')); @endphp
@if ($leaders->isNotEmpty())
    <ol class="podium glass" data-lens>
        @foreach ($leaders as $person)
            @php
                $songs = $winners->get($person->id)?->map->card() ?? collect(array_fill(0, $person->tops, null));
            @endphp
            <li @class(['is-me' => $person->is(auth()->user())])>
                <a href="{{ route('social.show', $person) }}">
                    <span class="podium__stack">
                        <x-avatar :user="$person" />
                        <canvas aria-hidden="true" data-pile="{{ json_encode($songs) }}" data-most="{{ $most }}"></canvas>
                    </span>
                    <span class="podium__name"><b>{{ $person->place }}</b><strong>{{ $person->name }}</strong>@if (! $open->has($person->id))<x-icon name="lock" /><span class="sr-only">Perfil privado</span>@endif</span>
                    <small>{{ $person->tops }} {{ $person->tops === 1 ? 'top' : 'tops' }}</small>
                </a>
            </li>
        @endforeach
    </ol>
@endif
@php $rest = $people->slice($leaders->count()); @endphp
@if ($rest->isNotEmpty())
    <ol class="ranks glass" start="{{ $leaders->count() + 1 }}">
        @foreach ($rest as $person)
            @php $top = $latest->get($person->id); @endphp
            <li @class(['is-me' => $person->is(auth()->user())])>
                <a href="{{ route('social.show', $person) }}">
                    <b>{{ $person->place }}</b>
                    <x-avatar :user="$person" />
                    <span class="ranks__name"><strong>{{ $person->name }}</strong><small>{{ '@'.$person->username }}</small></span>
                    @if ($top)
                        <span class="ranks__covers" data-covers>@foreach ($top->songs as $song)<x-cover :song="$song" />@endforeach</span>
                    @elseif (! $open->has($person->id))
                        <span class="ranks__lock"><x-icon name="lock" /><span>Privado</span></span>
                    @endif
                    <span class="ranks__tops"><strong>{{ $person->tops }}</strong> {{ $person->tops === 1 ? 'top' : 'tops' }}</span>
                </a>
            </li>
        @endforeach
    </ol>
@endif
