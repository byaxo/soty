<x-layout :title="'Top 5 de '.$period->label()" :songs="$ranking?->songs">
    <div class="sheet">
        <x-steps :period="$period" :ranking="$ranking" :step="1" />
        <div class="page-head">
            <h1>Tu top 5 de {{ $period->label() }}</h1>
            <p class="lead">Busca cada canción por su título y elígela para traer su portada. Si no aparece o no es tu versión, escríbela a mano y ponle tú la portada.</p>
        </div>

        <form method="post" action="{{ route('rankings.update', $period->key()) }}" data-editor data-search="{{ route('songs.search', absolute: false) }}" data-source="{{ $source }}" @if (! $period->isMonthly()) data-draft @endif>
            @csrf
            @method('put')
            @error('songs')<p class="error">{{ $message }}</p>@enderror
            <p class="notice" role="status" data-imported hidden>Este es el top 5 que hiciste sin cuenta. Pulsa «Guardar top 5» para conservarlo.</p>
            <p class="sr-only" aria-live="polite" data-live></p>
            <x-tiles title="Toca una portada para añadirla" />
            <ol class="rows" data-rows data-covers>
                @foreach ($rows as $i => $row)
                    <li class="row" data-row>
                        <span class="row__position" data-position>{{ $i + 1 }}</span>
                        <x-cover :title="$row['title']" :artist="$row['artist']" :art="$row['cover']" />
                        <div class="row__fields">
                            <p class="row__removed wide" data-removed hidden><span data-removed-text></span><button class="button button--quiet button--small" type="button" data-undo>Deshacer</button></p>
                            <input type="hidden" name="songs[{{ $i }}][cover]" value="{{ $row['cover'] }}" data-cover-input>
                            <input type="hidden" name="songs[{{ $i }}][was]" value="{{ $row['was'] }}">
                            <div class="field">
                                <label for="title-{{ $i }}">Canción</label>
                                <input class="input" id="title-{{ $i }}" name="songs[{{ $i }}][title]" value="{{ $row['title'] }}" maxlength="120" autocomplete="off" placeholder="Busca por título o artista" data-title-input @error("songs.$i.title") aria-invalid="true" aria-describedby="title-{{ $i }}-error" @enderror>
                                @error("songs.$i.cover")<p class="error">{{ $message }}</p>@enderror
                                @error("songs.$i.title")<p class="error" id="title-{{ $i }}-error">{{ $message }}</p>@enderror
                                <a class="listen" href="https://open.spotify.com" target="_blank" rel="noopener noreferrer" data-listen hidden>Escuchar en <img src="/spotify-black.svg" alt="Spotify" width="77" height="21"></a>
                                <x-photo data-photo />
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
                            <button class="move button button--quiet" type="button" data-up aria-label="Subir un puesto"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M8 14V3M3 8l5-5 5 5"/></svg></button>
                            <button class="move button button--quiet" type="button" data-down aria-label="Bajar un puesto"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M8 2v11M3 8l5 5 5-5"/></svg></button>
                            <button class="move button button--quiet" type="button" data-remove><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M3.5 3.5l9 9M12.5 3.5l-9 9"/></svg></button>
                        </div>
                    </li>
                @endforeach
            </ol>
            <div class="savebar actions">
                <button class="button">Guardar top 5</button>
                <span class="hint">Puedes guardar a medias. Las reseñas solo las ves tú.</span>
            </div>
        </form>
    </div>
</x-layout>
