@php
    $best = $annual[1]?->songs->isNotEmpty() ? $annual[1] : collect($months)->map(fn ($entry) => $entry[1])->last(fn ($ranking) => $ranking?->songs->isNotEmpty());
    $started = $annual[0]->isOpen($now);
@endphp
<x-layout :title="'Calendario de '.$year" :songs="$best?->songs" :index="($best?->winner_position ?? 1) - 1">
    <div class="calendar">
        <div class="calendar__head">
            <div>
                <h1>Calendario de {{ $year }}</h1>
                @if (! $started)
                    <p>Se estrena el 1 de enero. Ese día podrás hacer el primer mes.</p>
                @elseif ($done === 12 && $annual[1]?->isComplete())
                    <p>Año completo: tienes los doce meses y el top de {{ $year }}.</p>
                @else
                    <p>{{ match ($done) { 0 => 'Todavía no has hecho ningún mes.', 1 => 'Llevas 1 mes de 12.', default => "Llevas $done meses de 12." } }} {{ $year === $now->year ? 'Cada mes se abre el día 1.' : 'Puedes completarlo cuando quieras.' }}</p>
                @endif
            </div>
            <nav class="years glass" aria-label="Años" data-lens>
                <ul>
                    @foreach ($years as $option)
                        <li><a href="{{ route('calendar', $option) }}" @if ($option === $year) aria-current="page" @endif>{{ $option }}</a></li>
                    @endforeach
                </ul>
            </nav>
        </div>
        <ol class="months" data-covers>
            @foreach ($months as [$period, $ranking])
                @if ($period->month < 12)
                    <li><x-month :$period :$ranking :$now /></li>
                @else
                    <li class="december glass" data-lens>
                        <x-month :$period :$ranking :$now wide />
                        <x-month :period="$annual[0]" :ranking="$annual[1]" :$now wide />
                    </li>
                @endif
            @endforeach
        </ol>
        <x-credit :songs="collect([$annual, ...$months])->flatMap(fn ($entry) => $entry[1]?->songs ?? [])" />
    </div>
</x-layout>
