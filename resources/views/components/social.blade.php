@props(['title', 'heading' => null, 'songs' => null, 'index' => 0])
{{-- Las tres pestañas de Social, sobre el degradado. --}}
<x-layout :$title :$songs :$index>
    <div class="social">
        <div class="social__head">
            @if ($heading)<div><h1>{{ $title }}</h1><p>{{ $heading }}</p></div>@else<h1 class="sr-only">{{ $title }}</h1>@endif
            <nav class="years glass" aria-label="Social" data-lens>
                <ul>
                    @foreach (['social' => 'Amigos', 'social.world' => 'Mundo', 'social.profile' => 'Perfil'] as $route => $name)
                        <li><a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif>{{ $name }}</a></li>
                    @endforeach
                </ul>
            </nav>
        </div>
        {{ $slot }}
    </div>
</x-layout>
