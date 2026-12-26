@php $year = App\Support\Period::yearOf(Carbon\CarbonImmutable::now(config('soty.timezone'))); @endphp
<x-layout title="Crea tu top 5" description="Haz tu top 5 de canciones del año sin crear una cuenta y descarga dos historias de Instagram.">
    <div class="maker" data-maker="{{ json_encode(['short' => $year->label()]) }}">
        <section class="sheet" aria-labelledby="elige">
            <div class="page-head">
                <h1 id="elige">Tu top 5 de {{ $year->label() }}</h1>
                <p class="lead">Toca cinco portadas. No hace falta cuenta.</p>
            </div>
            <noscript><p class="error">Para elegir canciones hace falta JavaScript. Actívalo en tu navegador y recarga la página.</p></noscript>
            <div class="searchbar field" role="search">
                <label for="buscar">Busca una canción o un artista</label>
                <x-icon name="search" />
                <input class="input" id="buscar" type="search" maxlength="120" autocomplete="off" enterkeyhint="search" data-tiles-input>
            </div>
            <x-tiles />
            <details class="byhand">
                <summary>¿No está, o no es tu versión? Crea la canción</summary>
                <form data-byhand>
                    <div class="field"><label for="mano-titulo">Canción</label><input class="input" id="mano-titulo" name="title" maxlength="120" autocomplete="off" required></div>
                    <div class="field"><label for="mano-artista">Artista</label><input class="input" id="mano-artista" name="artist" maxlength="120" autocomplete="off" required></div>
                    <div class="field"><label for="mano-version">Versión (opcional)</label><input class="input" id="mano-version" name="version" maxlength="50" autocomplete="off" placeholder="En directo, acústica…"></div>
                    <div class="byhand__cover"><img alt="Tu portada" width="88" height="88" data-photo-preview hidden><x-photo data-photo /></div>
                    <button class="button">Añadir canción</button>
                    <p class="hint" role="status" data-byhand-note></p>
                </form>
            </details>
        </section>

        <section class="sheet" id="ordena" aria-labelledby="ordena-titulo" tabindex="-1" data-order hidden>
            <div class="page-head">
                <h2 id="ordena-titulo">Ordénalas y quédate con una</h2>
                <p>La que marques será tu canción del año. No tiene por qué ser la primera.</p>
            </div>
            <ol class="slots" data-slots></ol>
            <template data-slot>
                <li class="slot">
                    <span class="slot__position" data-position></span>
                    <canvas class="cover" aria-hidden="true" data-cover></canvas>
                    <div class="slot__name"><strong data-title></strong><span data-artist></span><x-photo data-photo /></div>
                    <label class="pick"><input type="radio" name="winner" data-winner><span>Mi canción del año<span class="sr-only" data-winner-title></span></span></label>
                    <div class="slot__move">
                        <button class="move button button--quiet" type="button" data-up><x-icon name="up" /></button>
                        <button class="move button button--quiet" type="button" data-down><x-icon name="down" /></button>
                        <button class="move button button--quiet" type="button" data-remove><x-icon name="close" /></button>
                    </div>
                </li>
            </template>
            <div class="words">
                <div class="field">
                    <label for="frase">Dedícale una frase (opcional)</label>
                    <textarea class="input" id="frase" maxlength="140" rows="2" placeholder="Sonaba el día que…" data-count="frase-cuenta" data-dedication></textarea>
                    <small id="frase-cuenta">Hasta 140 caracteres</small>
                </div>
                <div class="field">
                    <label for="firma">Tu nombre (opcional)</label>
                    <input class="input" id="firma" maxlength="40" autocomplete="nickname" data-name>
                    <small>Es la firma de tus historias.</small>
                </div>
            </div>
        </section>

        <section class="sheet" id="historias" aria-labelledby="historias-titulo" tabindex="-1" data-result hidden>
            <div class="page-head">
                <h2 id="historias-titulo">Tus historias</h2>
                <p>En el móvil, pulsa «Subir a story» en la que quieras y se abre Instagram. En el ordenador, descarga la imagen y súbela desde la app.</p>
                <x-app-offer />
            </div>
            <div class="story-pair">
                <x-story :level="3" kind="top" title="Tu top 5" :filename="'soty-top5-'.$year->key().'.png'" />
                <x-story :level="3" kind="winner" title="Tu canción del año" :filename="'soty-'.$year->key().'.png'" />
            </div>
            <div class="keep">
                <h3>¿Quieres guardarlo?</h3>
                <p>Ahora mismo tu top 5 solo está en este navegador. Con una cuenta lo tendrás en cualquier sitio, con reseñas y con un top 5 cada mes. Lo que has hecho aquí se pasa solo.</p>
                <p class="actions"><a class="button" href="{{ route('register') }}">Crear cuenta</a><button class="button button--quiet" type="button" data-reset>Empezar de nuevo</button></p>
            </div>
        </section>

        <p class="sr-only" aria-live="polite" data-live></p>
        <div class="tray" data-tray hidden>
            <div class="tray__note" data-tray-note hidden><span data-tray-note-text></span><button type="button" data-tray-undo>Deshacer</button></div>
            <ol data-tray-list aria-label="Tus canciones. Toca una para quitarla"></ol>
            <p data-tray-text></p>
            <a class="button button--small" href="#ordena" data-tray-next>Ordenar</a>
        </div>
    </div>
    <x-story-editor />
</x-layout>
