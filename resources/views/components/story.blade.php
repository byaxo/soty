@props(['kind', 'title', 'filename', 'level' => 2])
<figure>
    <h{{ $level }}>{{ $title }}</h{{ $level }}>
    <canvas class="story" data-story="{{ $kind }}" data-filename="{{ $filename }}" role="img" aria-label="{{ $title }}"></canvas>
    <div class="actions">
        <button class="button" type="button" data-post="{{ config('soty.instagram') }}" hidden>Subir a story<span class="sr-only">: {{ $title }}</span></button>
        <button class="button button--quiet" type="button" data-edit disabled>Personalizar<span class="sr-only">: {{ $title }}</span></button>
        <button class="button button--quiet" type="button" data-download disabled>Descargar<span class="sr-only">: {{ $title }}</span></button>
        <button class="button button--quiet" type="button" data-describe hidden>Copiar como texto<span class="sr-only">: {{ $title }}</span></button>
    </div>
    <p class="hint" role="status" data-story-status></p>
</figure>
