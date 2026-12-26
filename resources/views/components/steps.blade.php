@props(['period', 'ranking', 'step'])
@php
    $open = $period->isOpen(auth()->user()->localNow());
    $complete = (bool) $ranking?->isComplete();
    $steps = [
        ['Top 5', route('rankings.edit', $period->key()), true],
        [Str::ucfirst($period->winnerName()), route('rankings.winner', $period->key()), $complete && $open],
        ['Historias', route('rankings.stories', $period->key()), $complete],
    ];
@endphp
<nav aria-label="Pasos">
    <ol class="steps">
        @foreach ($steps as $i => [$name, $url, $enabled])
            <li @if ($i + 1 === $step) aria-current="step" @endif @class(['off' => ! $enabled])>
                @if ($enabled && $i + 1 !== $step)<a href="{{ $url }}">{{ $name }}</a>@else<span>{{ $name }}</span>@endif
            </li>
        @endforeach
    </ol>
</nav>
