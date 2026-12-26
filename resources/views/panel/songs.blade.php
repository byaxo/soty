<x-layout :title="'Top 5 de '.$period->label()">
    <div class="wrap page">
        <x-steps :period="$period" :ranking="$ranking" :step="1" />
        <div class="page-head">
            <h1>Tu top 5 de {{ $period->label() }}</h1>
            <p class="lead">Ordénalas de la que más te gusta a la que menos. Puedes guardar a medias y volver luego.</p>
        </div>

        <form method="post" action="{{ route('rankings.update', $period->key()) }}" data-editor>
            @csrf
            @method('put')
            @error('songs')<p class="error">{{ $message }}</p>@enderror
            <p class="sr-only" aria-live="polite" data-live></p>
            <ol class="rows" data-rows data-disc-group>
                @foreach ($rows as $i => $row)
                    <li class="row" data-row>
                        <span class="row__position" data-position>{{ $i + 1 }}</span>
                        <x-disc :title="$row['title']" :artist="$row['artist']" />
                        <div class="row__fields">
                            <input type="hidden" name="songs[{{ $i }}][was]" value="{{ $row['was'] }}">
                            <div class="field">
                                <label for="title-{{ $i }}">Canción</label>
                                <input class="input" id="title-{{ $i }}" name="songs[{{ $i }}][title]" value="{{ $row['title'] }}" maxlength="120" autocomplete="off" data-title-input @error("songs.$i.title") aria-invalid="true" aria-describedby="title-{{ $i }}-error" @enderror>
                                @error("songs.$i.title")<p class="error" id="title-{{ $i }}-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="field">
                                <label for="artist-{{ $i }}">Artista</label>
                                <input class="input" id="artist-{{ $i }}" name="songs[{{ $i }}][artist]" value="{{ $row['artist'] }}" maxlength="120" autocomplete="off" data-artist-input @error("songs.$i.artist") aria-invalid="true" aria-describedby="artist-{{ $i }}-error" @enderror>
                                @error("songs.$i.artist")<p class="error" id="artist-{{ $i }}-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="field wide">
                                <label for="review-{{ $i }}">Reseña (opcional)</label>
                                <textarea class="input" id="review-{{ $i }}" name="songs[{{ $i }}][review]" maxlength="500" rows="2" data-count="review-{{ $i }}-count">{{ $row['review'] }}</textarea>
                                <small id="review-{{ $i }}-count">Hasta 500 caracteres</small>
                                @error("songs.$i.review")<p class="error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <div class="row__move">
                            <button class="move" type="button" data-up aria-label="Subir un puesto"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M8 14V3M3 8l5-5 5 5"/></svg></button>
                            <button class="move" type="button" data-down aria-label="Bajar un puesto"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M8 2v11M3 8l5 5 5-5"/></svg></button>
                        </div>
                    </li>
                @endforeach
            </ol>
            <div class="savebar actions">
                <button class="button">Guardar top 5</button>
                <span class="hint">Las reseñas solo las ves tú.</span>
            </div>
        </form>
    </div>
</x-layout>
