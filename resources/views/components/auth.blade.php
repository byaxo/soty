@props(['title'])
<x-layout :title="$title">
    <div class="auth glass">
        <h1>{{ $title }}</h1>
        {{ $slot }}
    </div>
</x-layout>
