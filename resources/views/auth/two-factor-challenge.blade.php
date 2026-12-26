<x-auth title="Un paso más">
    <form method="post" action="{{ route('two-factor.login.store') }}">
        @csrf
        <x-field name="code" label="Código de tu app de autenticación" inputmode="numeric" autocomplete="one-time-code" required autofocus />
        <button class="button">Entrar</button>
    </form>
    <details class="alt">
        <summary>No tengo el móvil a mano</summary>
        <form method="post" action="{{ route('two-factor.login.store') }}">
            @csrf
            <x-field name="recovery_code" label="Código de recuperación" autocomplete="off" required hint="Cada código sirve una sola vez." />
            <button class="button">Usar código de recuperación</button>
        </form>
    </details>
</x-auth>
