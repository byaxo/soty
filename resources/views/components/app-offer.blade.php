{{-- La enseña phone.js, y solo en un navegador de Android. --}}
@if (is_file(config('soty.apk')))
    <p class="hint" data-app-offer hidden>Con <a href="{{ route('app') }}">la app de soty</a> «Subir a story» abre Instagram directamente, sin pasar por el menú de compartir.</p>
@endif
