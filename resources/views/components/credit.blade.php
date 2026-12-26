@props(['songs'])
{{-- Spotify pide su logo y un enlace a cada canción allí donde se vean sus portadas o sus títulos. --}}
@php $linked = collect($songs)->filter->spotifyUrl(); @endphp
@if ($linked->isNotEmpty())
    <div class="credit">
        <img src="/spotify-black.svg" alt="Spotify" width="88" height="24">
        <p><span class="sr-only">Escuchar en Spotify:</span> @foreach ($linked as $song)<a href="{{ $song->spotifyUrl() }}" target="_blank" rel="noopener noreferrer">{{ $song->title }}</a>@if (! $loop->last), @endif @endforeach</p>
    </div>
@endif
