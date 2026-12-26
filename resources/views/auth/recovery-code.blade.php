<x-auth title="Guarda tu código">
    <div class="keep-code">
    <p>Es la única forma de volver a entrar si olvidas la contraseña. No lo volveremos a mostrar.</p>
    <p class="code" id="code" translate="no">{{ $code }}</p>
    <div class="actions" data-code="{{ $code }}" hidden>
        <button class="button button--quiet" type="button" data-code-copy>Copiar código</button>
        <button class="button button--quiet" type="button" data-code-save>Guardar en un archivo</button>
        <p class="sr-only" role="status" data-code-status></p>
    </div>
    <p>También vale una captura de pantalla o apuntarlo en papel.</p>
    <form method="post" action="{{ route('recovery.saved') }}">
        @csrf
        <button class="button">Ya lo he guardado</button>
    </form>
    </div>
</x-auth>
