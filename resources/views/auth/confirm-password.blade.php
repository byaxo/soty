<x-auth title="Confirma que eres tú">
    <form method="post" action="{{ route('password.confirm.store') }}">
        @csrf
        <x-field name="password" label="Contraseña" type="password" autocomplete="current-password" required autofocus hint="La pedimos antes de tocar algo delicado de tu cuenta." />
        <button class="button">Continuar</button>
    </form>
</x-auth>
