@props(['user'])
{{-- La foto de alguien. Sin foto, su inicial con las letras y los colores que tendría como canción. --}}
<span {{ $attributes->class('avatar') }} aria-hidden="true" @if (! $user->avatar) data-covers @endif>
    @if ($user->avatar)
        <img src="{{ route('covers.own.show', $user->avatar) }}" alt="" loading="lazy">
    @else
        <canvas data-cover data-title="{{ Str::substr($user->name, 0, 1) }}" data-artist="{{ $user->username }}" data-art="" data-initial></canvas>
    @endif
</span>
