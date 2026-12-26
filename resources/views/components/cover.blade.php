@props(['song' => null, 'title' => null, 'artist' => null, 'art' => null])
<canvas data-cover data-title="{{ $song?->title ?? $title }}" data-artist="{{ $song?->artist ?? $artist }}" data-art="{{ $song?->cover ?? $art }}" aria-hidden="true" {{ $attributes->class('cover') }}></canvas>
