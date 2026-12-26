{{-- Botón para elegir una foto como portada. Lo activa cover.js. --}}
<label {{ $attributes->class('photo') }}>
    <input class="sr-only" type="file" accept="image/*">
    <x-icon name="image" />
    <span data-photo-text>Poner portada</span>
</label>
