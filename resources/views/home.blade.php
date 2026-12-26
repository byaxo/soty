@php
    $period = App\Support\Period::monthOf(Carbon\CarbonImmutable::now(config('soty.timezone')));
    $example = [
        'name' => 'Ejemplo',
        'period' => ['short' => '2024'],
        'winner' => 2,
        'dedication' => 'Sonó en todos los trayectos en coche del verano. Todavía no me he cansado.',
        'songs' => [
            ['title' => 'Birds of a Feather', 'artist' => 'Billie Eilish'],
            ['title' => 'Good Luck, Babe!', 'artist' => 'Chappell Roan'],
            ['title' => 'Potra Salvaje', 'artist' => 'Isabel Aaiún'],
            ['title' => 'Espresso', 'artist' => 'Sabrina Carpenter'],
            ['title' => 'Not Like Us', 'artist' => 'Kendrick Lamar'],
        ],
    ];
    $hero = ['winner' => 1, 'songs' => [$example['songs'][2], $example['songs'][0], $example['songs'][3], $example['songs'][1], $example['songs'][4]]] + $example;
@endphp
<x-layout>
    <section class="stage" data-stage="{{ json_encode($hero) }}">
        <div class="stage__ask">
            <h1>¿Cuál es tu canción del año?</h1>
            <p class="lead">Escríbela y mira cómo queda tu historia de Instagram.</p>
            <div class="stage__form glass">
                <div class="field"><label for="stage-title">Canción</label><input class="input" id="stage-title" data-stage-title maxlength="60" autocomplete="off"></div>
                <div class="field"><label for="stage-artist">Artista</label><input class="input" id="stage-artist" data-stage-artist maxlength="60" autocomplete="off"></div>
                <a class="button" href="{{ auth()->check() ? route('panel') : route('register') }}">Crear mi top 5</a>
            </div>
        </div>
        <div class="stage__show" aria-hidden="true">
            <div class="phone"><canvas class="story" data-story="winner"></canvas></div>
            <ol class="toplist" data-covers>
                @foreach ($hero['songs'] as $i => $song)
                    <li><span>{{ $i + 1 }}</span><x-cover :title="$song['title']" :artist="$song['artist']" /><p><strong @if (! $i) data-first-title @endif>{{ $song['title'] }}</strong><small @if (! $i) data-first-artist @endif>{{ $song['artist'] }}</small></p></li>
                @endforeach
            </ol>
        </div>
    </section>

    <div class="sheet landing">
        <section class="duo">
            <div>
                <h2>Un top 5 para todo el año</h2>
                <p>Busca tus cinco canciones, ordénalas y escribe una reseña de cada una. Puedes ir cambiándolo hasta que te convenza.</p>
                <p>Cuando lo tengas, escoge una sola: esa es tu soty, <span lang="en">song of the year</span>. Dedícale una frase.</p>
            </div>
            <div>
                <h2>Y otro que solo abre dos días al mes</h2>
                <p>La sotm, <span lang="en">song of the month</span>, se elige los dos últimos días de cada mes. En {{ $period->monthName() }}, el {{ $period->opensOn()->day }} y el {{ $period->lastDay()->day }}.</p>
                <ol class="days" aria-hidden="true">
                    @foreach (range(1, $period->lastDay()->day) as $day)
                        <li @class(['open' => $day >= $period->opensOn()->day])>{{ $day }}</li>
                    @endforeach
                </ol>
            </div>
        </section>

        <section>
            <div class="sample" data-stories="{{ json_encode($example) }}">
                <div>
                    <h2>Dos historias listas para Instagram</h2>
                    <p class="lead">Una con tu top 5 y otra con tu canción y su dedicatoria. Se crean en tu navegador, al tamaño exacto de una historia.</p>
                    <p>Desde el móvil las compartes directamente. Desde el ordenador, las descargas.</p>
                    <a class="button" href="{{ auth()->check() ? route('panel') : route('register') }}">Crear mi top 5</a>
                </div>
                <div class="phones">
                    <figure><canvas class="story" data-story="top" role="img" aria-label="Ejemplo de historia con un top 5 de 2024"></canvas></figure>
                    <figure><canvas class="story" data-story="winner" role="img" aria-label="Ejemplo de historia con la canción del año y su dedicatoria"></canvas></figure>
                </div>
            </div>
        </section>

        <section>
            <div>
                <h2>Tu cuenta, bien cerrada</h2>
                <div class="facts">
                    <div><h3>No sabemos tu contraseña</h3><p>Guardamos una huella calculada con Argon2id. Sirve para comprobarla, no para leerla.</p></div>
                    <div><h3>Tus palabras van cifradas</h3><p>Las reseñas y las dedicatorias se cifran antes de llegar a la base de datos.</p></div>
                    <div><h3>Sin rastreadores</h3><p>Ni anuncios, ni analítica, ni botones de terceros. Solo las cookies que hacen falta para entrar.</p></div>
                </div>
                <a href="{{ route('security') }}">Lee cómo protegemos tu cuenta</a>
            </div>
        </section>
    </div>
</x-layout>
