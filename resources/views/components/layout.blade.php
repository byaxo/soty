@props(['title' => null, 'songs' => null, 'index' => 0, 'description' => null])
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? "$title | soty" : 'soty: tu canción del año' }}</title>
    <meta name="description" content="{{ $description ?? 'Haz el top 5 de tus canciones del año, elige la favorita y compártelo en dos historias de Instagram.' }}">
    <meta name="theme-color" content="#2400a9">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/icon-180.png">
    <link rel="manifest" href="/manifest.webmanifest">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body @class(['app' => auth()->check()])>
    <canvas class="wall" aria-hidden="true" data-wall="{{ json_encode(['songs' => collect($songs)->map->card()->values(), 'index' => $index]) }}"></canvas>
    <a class="skip" href="#contenido">Saltar al contenido</a>
    @auth
        @php
            $year = auth()->user()->localNow()->year;
            $asking = auth()->user()->friendRequests()->count();
        @endphp
        <header class="rail">
            <a class="wordmark" href="{{ route('panel') }}"><x-wordmark /></a>
            <p class="rail__hello">Hola, {{ auth()->user()->name }}</p>
            <nav class="tabs" aria-label="Principal" data-lens>
                <a href="{{ route('panel') }}" @if (request()->routeIs('panel', 'calendar')) aria-current="page" @endif><x-icon name="home" />Panel</a>
                <a href="{{ route('rankings.edit', $year) }}" @if (request()->is("panel/$year", "panel/$year/*")) aria-current="page" @endif><x-icon name="list" />Top 5</a>
                <a href="{{ route('social') }}" @if (request()->routeIs('social', 'social.*')) aria-current="page" @endif><x-icon name="people" />Social @if ($asking)<b class="tabs__count">{{ $asking }}<span class="sr-only"> {{ $asking === 1 ? 'solicitud' : 'solicitudes' }}</span></b>@endif</a>
                <a href="{{ route('account') }}" @if (request()->routeIs('account')) aria-current="page" @endif><x-icon name="user" />Cuenta</a>
            </nav>
        </header>
    @else
        <header class="top glass" data-lens>
            <a class="wordmark" href="{{ route('home') }}"><x-wordmark /></a>
            <nav aria-label="Principal">
                <a href="{{ route('login') }}">Entrar</a>
                <a class="button button--small" href="{{ route('create') }}" @if (request()->routeIs('create')) aria-current="page" @endif>Crear top 5</a>
            </nav>
        </header>
    @endauth
    <main id="contenido">
        @if (session('status') && ! str_starts_with(session('status'), 'two-factor') && ! in_array(session('status'), ['password-updated', 'recovery-codes-generated']))
            <p class="flash" role="status">{{ session('status') }}</p>
        @endif
        {{ $slot }}
    </main>
    <footer class="foot">
        <a href="{{ route('app') }}"><x-icon name="phone" />soty en el móvil</a>
        <a href="{{ route('security') }}"><x-icon name="shield" />Seguridad</a>
        <a href="{{ route('terms') }}"><x-icon name="page" />Términos y condiciones</a>
        <a href="https://github.com/byaxo/soty" target="_blank" rel="noopener noreferrer"><x-icon name="code" />Código en GitHub<span class="sr-only"> (se abre en otra pestaña)</span></a>
        @auth
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button><x-icon name="exit" />Salir</button>
            </form>
        @endauth
    </footer>
</body>
</html>
