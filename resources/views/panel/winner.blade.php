@php
    $picked = old('winner_position', $ranking->winner_position);
    $dedication = old('dedication', $ranking->dedication);
@endphp
<x-layout :title="'Tu '.$period->winnerName()">
    <div class="wrap page">
        <x-steps :period="$period" :ranking="$ranking" :step="2" />
        <div class="page-head">
            <h1>Quédate con una</h1>
            <p class="lead">Tu {{ $period->winnerName() }} no tiene por qué ser la número 1. Elige la que contarías dentro de diez años.</p>
        </div>
        <form class="stack" method="post" action="{{ route('rankings.winner.update', $period->key()) }}">
            @csrf
            @method('put')
            <fieldset class="choices" data-disc-group>
                <legend class="sr-only">Tu {{ $period->winnerName() }}</legend>
                @foreach ($ranking->songs as $song)
                    <label class="choice">
                        <input type="radio" name="winner_position" value="{{ $song->position }}" required @checked($picked == $song->position)>
                        <x-disc :song="$song" />
                        <span class="choice__name">{{ $song->title }}<span>{{ $song->artist }}</span></span>
                        <span class="choice__picked" aria-hidden="true">Elegida</span>
                    </label>
                @endforeach
            </fieldset>
            @error('winner_position')<p class="error">{{ $message }}</p>@enderror
            <div class="field page-head">
                <label for="dedication">Dedícale una frase</label>
                <textarea class="input" id="dedication" name="dedication" maxlength="140" rows="3" data-count="dedication-count" placeholder="Sonaba el día que…">{{ is_string($dedication) ? $dedication : '' }}</textarea>
                <small id="dedication-count">Hasta 140 caracteres</small>
                <small>Esta frase sí sale en la historia.</small>
                @error('dedication')<p class="error">{{ $message }}</p>@enderror
            </div>
            <button class="button">Guardar {{ $period->winnerName() }}</button>
        </form>
    </div>
</x-layout>
