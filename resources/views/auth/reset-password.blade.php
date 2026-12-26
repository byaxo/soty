<x-auth title="Elige otra contraseña">
    <form method="post" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-field name="email" label="Correo" type="email" :value="$request->query('email')" autocomplete="username" required />
        <x-field name="password" label="Contraseña nueva" type="password" autocomplete="new-password" minlength="12" maxlength="128" required autofocus hint="Al menos 12 caracteres." />
        <x-field name="password_confirmation" label="Repite la contraseña" type="password" autocomplete="new-password" required />
        <button class="button">Cambiar contraseña</button>
    </form>
</x-auth>
