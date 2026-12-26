@props(['title'])
<x-layout :title="$title">
    <div class="auth">
        <div class="auth__form">
            <h1>{{ $title }}</h1>
            {{ $slot }}
        </div>
        <div class="auth__wall" aria-hidden="true"><canvas data-block="Cinco canciones y solo una se queda"></canvas></div>
    </div>
</x-layout>
