@props(['user', 'ranking', 'mine' => false])
{{-- Un top dentro de un perfil: sus cinco portadas y, si es propio, lo que se puede hacer con él. --}}
@php $period = $ranking->isCustom() ? null : $ranking->period(); @endphp
<li class="top-card glass">
    <a href="{{ route('social.top', [$user, $ranking->key()]) }}">
        <strong>{{ match (true) { $period === null => $ranking->title, $period->isMonthly() => Str::ucfirst($period->monthName()), default => 'Todo el año' } }}<span class="sr-only">{{ $period?->isMonthly() ? " de $period->year" : ($period ? " $period->year" : '') }}</span></strong>
        <span class="top-card__covers" data-covers>@foreach ($ranking->songs as $song)<x-cover :song="$song" />@endforeach</span>
        <small>{{ $ranking->winner() ? 'Ganó '.$ranking->winner()->title : 'Empieza por '.$ranking->songs->first()->title }}</small>
    </a>
    @if ($mine)
        <form method="post" action="{{ route('social.pin', $ranking->key()) }}">
            @csrf @method('put')
            <button class="top-card__pin" aria-pressed="{{ $ranking->pinned_at ? 'true' : 'false' }}" aria-label="{{ ($ranking->pinned_at ? 'Soltar ' : 'Fijar ').$ranking->label() }}"><x-icon name="pin" /></button>
        </form>
        @if (! $period)
            <div class="top-card__links">
                <a href="{{ route('social.custom.edit', $ranking->key()) }}">Editar<span class="sr-only"> {{ $ranking->title }}</span></a>
                <a href="{{ route('social.custom.story', $ranking->key()) }}">Ver historia<span class="sr-only"> de {{ $ranking->title }}</span></a>
            </div>
        @endif
    @endif
</li>
