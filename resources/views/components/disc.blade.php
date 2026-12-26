@props(['song' => null, 'title' => null, 'artist' => null])
<canvas data-disc data-title="{{ $song?->title ?? $title }}" data-artist="{{ $song?->artist ?? $artist }}" aria-hidden="true"
    {{ $attributes->class(['disc', 'disc--empty' => ! ($song || $title)]) }}></canvas>
