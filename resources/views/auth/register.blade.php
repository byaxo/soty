<x-auth title="Crea tu cuenta">
    <form method="post" action="{{ route('register.store') }}">
        @csrf
        <input type="hidden" name="timezone" data-timezone>
        <x-field name="username" label="Usuario" minlength="3" maxlength="30" pattern="[A-Za-z0-9._\-]+" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus hint="Letras sin tilde, números, puntos y guiones. No pedimos correo." />
        <x-field name="password" label="Contraseña" type="password" autocomplete="new-password" minlength="12" maxlength="128" required hint="Al menos 12 caracteres. Una frase larga funciona mejor que símbolos raros." />
        <x-field name="password_confirmation" label="Repite la contraseña" type="password" autocomplete="new-password" required />
        <div>
            <label class="check"><input type="checkbox" name="terms" value="1" required @checked(old('terms'))>
                <span>Tengo 14 años o más y acepto los <a href="{{ route('terms') }}" target="_blank">términos y condiciones</a></span></label>
            @error('terms')<p class="error">{{ $message }}</p>@enderror
        </div>
        <button class="button">Crear cuenta</button>
    </form>
    <p class="alt">¿Ya tienes cuenta? <a href="{{ route('login') }}">Entra</a></p>
    <p><a href="{{ route('security') }}">Cómo guardamos tu contraseña</a></p>
</x-auth>
