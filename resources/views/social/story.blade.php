@php
    $story = [
        'name' => auth()->user()->name,
        'period' => ['short' => $ranking->title, 'title' => $ranking->title],
        'winner' => null,
        'dedication' => null,
        'songs' => $ranking->songs->map->card(),
    ];
@endphp
<x-layout :title="'Historia de «'.$ranking->title.'»'" :songs="$ranking->songs">
    <div class="sheet">
        <div class="page-head">
            <h1>Tu historia</h1>
            <p class="lead">En el móvil, pulsa «Subir a story» y se abre Instagram. En el ordenador, descarga la imagen y súbela desde la app.</p>
            <x-app-offer />
        </div>
        <div class="story-pair" data-stories="{{ json_encode($story) }}" data-owner="{{ auth()->id() }}">
            <x-story kind="top" :title="$ranking->title" :filename="'soty-'.$ranking->key().'.png'" />
        </div>
        <x-credit :songs="$ranking->songs" />
    </div>
    <x-story-editor />
</x-layout>
