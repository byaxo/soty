@props(['song' => null, 'title' => null, 'artist' => null])
<canvas data-cover data-title="{{ $song?->title ?? $title }}" data-artist="{{ $song?->artist ?? $artist }}" aria-hidden="true" {{ $attributes->class('cover') }}></canvas>
