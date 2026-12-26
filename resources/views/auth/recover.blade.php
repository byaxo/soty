<x-auth title="Recupera tu cuenta">
    <form method="post" action="{{ route('recovery.recover') }}">
        @csrf
        <x-field name="username" label="Usuario" maxlength="30" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus />
        <x-field name="recovery_code" label="Código de recuperación" maxlength="60" autocomplete="off" autocapitalize="characters" spellcheck="false" required hint="Te lo dimos al crear la cuenta. Son 20 letras y números; da igual si pones los guiones." />
        <x-field name="password" label="Contraseña nueva" type="password" autocomplete="new-password" minlength="12" maxlength="128" required hint="Al menos 12 caracteres." />
        <x-field name="password_confirmation" label="Repite la contraseña" type="password" autocomplete="new-password" required />
        <button class="button">Cambiar contraseña</button>
    </form>
    <p class="alt"><a href="{{ route('login') }}">Volver a entrar</a></p>
    <p>Sin el código no podemos devolverte la cuenta, porque no tenemos otra forma de saber que es tuya.</p>
</x-auth>
