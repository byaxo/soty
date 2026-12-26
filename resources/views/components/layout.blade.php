@props(['title' => null, 'pink' => false, 'description' => null])
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? "$title | soty" : 'soty: tu canción del año' }}</title>
    <meta name="description" content="{{ $description ?? 'Haz el top 5 de tus canciones del año, elige la favorita y compártelo en dos historias de Instagram.' }}">
    <meta name="theme-color" content="{{ $pink ? '#f7c6d9' : '#fff5f9' }}">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body @class(['on-pink' => $pink])>
    <a class="skip" href="#contenido">Saltar al contenido</a>
    <header class="top wrap">
        <a class="wordmark" href="{{ auth()->check() ? route('panel') : route('home') }}">soty</a>
        <nav aria-label="Principal">
            @auth
                <a href="{{ route('panel') }}">Panel</a>
                <a href="{{ route('account') }}">Cuenta</a>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="linklike">Salir</button>
                </form>
            @else
                <a href="{{ route('login') }}">Entrar</a>
                <a class="button button--small" href="{{ route('register') }}">Crear cuenta</a>
            @endauth
        </nav>
    </header>
    @if (session('status') && ! str_starts_with(session('status'), 'two-factor') && ! in_array(session('status'), ['password-updated', 'recovery-codes-generated']))
        <div class="flash" role="status"><p class="wrap">{{ session('status') }}</p></div>
    @endif
    <main id="contenido">{{ $slot }}</main>
    <footer class="foot">
        <div class="wrap">
            <span class="wordmark">soty</span>
            <a href="{{ route('security') }}">Seguridad</a>
            <a href="{{ route('terms') }}">Términos y condiciones</a>
        </div>
    </footer>
</body>
</html>
