@props(['period', 'ranking', 'now', 'wide' => false])
{{-- Un top dentro del calendario. Hecho enseña su canción; si falta, vidrio vacío con el nombre. --}}
@php
    $name = $period->isMonthly() ? Str::ucfirst($period->monthName()) : $period->label();
    $count = $ranking?->songs->count() ?? 0;
    $complete = (bool) $ranking?->isComplete();
    $song = $ranking?->winner() ?? $ranking?->songs->first();
    $note = match (true) {
        $ranking?->winner() !== null => $song->title,
        $complete => 'Elige la favorita',
        default => "$count de 5 canciones",
    };
    $url = match (true) {
        ! $complete => route('rankings.edit', $period->key()),
        ! $ranking->winner() => route('rankings.winner', $period->key()),
        default => route('rankings.stories', $period->key()),
    };
    $current = $period->isMonthOf($now);
@endphp
@if (! $period->isOpen($now))
    <div class="month month--empty month--later">
        <canvas aria-hidden="true" data-letters="{{ $name }}" data-phase="{{ $period->month }}"></canvas>
        <small><span><span class="sr-only">{{ $name }}: </span>Se abre el {{ $period->opensOn()->translatedFormat('j \d\e F') }}</span></small>
    </div>
@elseif (! $song)
    <a @class(['month month--empty', 'is-now' => $current]) href="{{ $url }}" @if ($current) aria-current="date" @endif>
        <canvas aria-hidden="true" data-letters="{{ $name }}" data-phase="{{ $period->month }}"></canvas>
        <small><x-icon name="plus" /><span>Crear top 5<span class="sr-only"> de {{ $period->label() }}</span></span></small>
    </a>
@elseif ($wide)
    <a @class(['month month--done', 'is-now' => $current]) href="{{ $url }}" @if ($current) aria-current="date" @endif>
        <x-cover :song="$song" />
        <span class="month__side">
            <canvas aria-hidden="true" data-letters="{{ $name }}" data-phase="{{ $period->month }}"></canvas>
            <span><strong><span class="sr-only">{{ $name }}: </span>{{ $note }}</strong><small>{{ $song->artist }}</small></span>
        </span>
    </a>
@else
    <a @class(['month month--done', 'is-now' => $current, 'is-whole' => strlen((string) $song->cover) === 22]) href="{{ $url }}" @if ($current) aria-current="date" @endif>
        <x-cover :song="$song" />
        <span class="month__plate" data-lens><strong>{{ $name }}</strong><small>{{ $note }}</small></span>
    </a>
@endif
