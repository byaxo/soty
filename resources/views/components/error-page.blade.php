@props(['title'])
{{-- Sin sesión ni base de datos: tiene que funcionar aunque lo demás falle. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | soty</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @vite('resources/css/app.css')
</head>
<body class="on-pink">
    <main class="wrap errorpage">
        <h1>{{ $title }}</h1>
        <p class="lead">{{ $slot }}</p>
        <a class="button" href="/">Ir al inicio</a>
    </main>
</body>
</html>
