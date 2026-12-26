<x-layout title="Código de recuperación">
    <div class="sheet sheet--read stack">
        <h1>Código de recuperación</h1>
        <p class="lead">Vamos a crear uno nuevo y a enseñártelo una sola vez. El anterior dejará de servir.</p>
        <form method="post" action="{{ route('account.recovery.renew') }}">@csrf
            <button class="button">Crear código</button>
        </form>
        <p><a href="{{ route('account') }}">Volver a tu cuenta</a></p>
    </div>
</x-layout>
