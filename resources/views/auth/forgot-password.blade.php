<x-auth title="Cambia tu contraseña">
    <form method="post" action="{{ route('password.email') }}">
        @csrf
        <x-field name="email" label="Correo de tu cuenta" type="email" autocomplete="username" required autofocus hint="Te enviaremos un enlace que caduca en 60 minutos." />
        <button class="button">Enviar enlace</button>
    </form>
    <p class="alt"><a href="{{ route('login') }}">Volver a entrar</a></p>
</x-auth>
