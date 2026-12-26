@props(['title'])
<x-layout :title="$title" pink>
    <div class="auth wrap">
        <div>
            <h1>{{ $title }}</h1>
            {{ $slot }}
        </div>
        <div class="auth__disc" data-disc-group>
            <x-disc title="Tu canción" artist="{{ now()->year }}" data-text />
        </div>
    </div>
</x-layout>
