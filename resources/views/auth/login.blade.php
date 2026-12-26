<x-auth title="Entra en tu ranking">
    <form method="post" action="{{ route('login.store') }}">
        @csrf
        <x-field name="username" label="Usuario" maxlength="30" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus />
        <x-field name="password" label="Contraseña" type="password" autocomplete="current-password" required />
        <label class="check"><input type="checkbox" name="remember" value="1"> <span>Mantener la sesión 30 días en este dispositivo</span></label>
        <button class="button">Entrar</button>
    </form>
    <p class="alt"><a href="{{ route('recovery.show') }}">He olvidado mi contraseña</a></p>
    <p>¿Aún no tienes cuenta? <a href="{{ route('register') }}">Crea una</a></p>
</x-auth>
