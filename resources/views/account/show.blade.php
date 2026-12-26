<x-layout title="Tu cuenta">
    <div class="sheet sheet--read">
        <div class="page-head"><h1>Tu cuenta</h1><p>{{ $user->username }}</p></div>
        @if (session('status') === 'password-updated')<p class="page-head" role="status"><strong>Contraseña cambiada. Hemos cerrado tus otras sesiones.</strong></p>@endif
        <div class="sections">
            <section>
                <h2>Tus datos</h2>
                <form method="post" action="{{ route('account.update') }}">
                    @csrf @method('put')
                    <x-field name="name" label="Nombre" :value="$user->name" maxlength="40" autocomplete="nickname" required hint="Es la firma que sale en tus historias." />
                    <div class="field">
                        <label for="timezone">Zona horaria</label>
                        <select class="input" id="timezone" name="timezone" aria-describedby="timezone-hint">
                            @foreach (timezone_identifiers_list() as $zone)<option @selected(old('timezone', $user->timezone) === $zone)>{{ $zone }}</option>@endforeach
                        </select>
                        <small id="timezone-hint">Decide cuándo empiezan los dos últimos días del mes.</small>
                        @error('timezone')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <button class="button">Guardar datos</button>
                </form>
            </section>
            <section>
                <h2>Segundo paso al entrar</h2>
                <div>
                    @if ($user->hasEnabledTwoFactorAuthentication())
                        <p>Activado. Además de la contraseña pedimos un código de tu móvil.</p>
                        <a class="button button--quiet" href="{{ route('account.two-factor') }}">Gestionar segundo paso</a>
                    @else
                        <p>Actívalo y nadie podrá entrar solo con tu contraseña: hará falta también un código de tu móvil.</p>
                        <a class="button" href="{{ route('account.two-factor') }}">Activar segundo paso</a>
                    @endif
                </div>
            </section>
            <section>
                <h2>Contraseña</h2>
                <form method="post" action="{{ route('user-password.update') }}">
                    @csrf @method('put')
                    <x-field name="current_password" label="Contraseña actual" type="password" bag="updatePassword" autocomplete="current-password" required />
                    <x-field name="password" label="Contraseña nueva" type="password" bag="updatePassword" autocomplete="new-password" minlength="12" maxlength="128" required hint="Al menos 12 caracteres." />
                    <x-field name="password_confirmation" label="Repite la contraseña nueva" type="password" bag="updatePassword" autocomplete="new-password" required />
                    <button class="button">Cambiar contraseña</button>
                </form>
            </section>
            <section>
                <h2>Código de recuperación</h2>
                <div>
                    <p>{{ $user->recovery_code ? 'Es la única forma de volver a entrar si olvidas la contraseña. Si lo has perdido, crea otro y el anterior dejará de servir.' : 'Aún no tienes. Créalo: es la única forma de volver a entrar si olvidas la contraseña.' }}</p>
                    <a class="button button--quiet" href="{{ route('account.recovery') }}">Crear código nuevo</a>
                </div>
            </section>
            <section>
                <h2>Sesiones</h2>
                <form method="post" action="{{ route('account.sessions.destroy') }}">
                    @csrf @method('delete')
                    <p>{{ $sessions > 1 ? "Tienes $sessions sesiones abiertas, contando esta." : 'Solo tienes abierta esta sesión.' }} Si has entrado en un dispositivo que no es tuyo, cierra las demás.</p>
                    <x-field name="password" id="sessions-password" label="Tu contraseña" type="password" bag="sessions" autocomplete="current-password" required />
                    <button class="button button--quiet">Cerrar las demás sesiones</button>
                </form>
            </section>
            <section>
                <h2>Tus datos en un archivo</h2>
                <div>
                    <p>Todo lo que guardamos de ti, en formato JSON.</p>
                    <a class="button button--quiet" href="{{ route('account.export') }}">Descargar mis datos</a>
                </div>
            </section>
            <section>
                <h2>Borrar la cuenta</h2>
                <form method="post" action="{{ route('account.destroy') }}">
                    @csrf @method('delete')
                    <p>Se borran al momento tu cuenta, tus rankings, tus reseñas y tus sesiones. No se puede deshacer.</p>
                    <x-field name="password" id="deletion-password" label="Tu contraseña" type="password" bag="deletion" autocomplete="current-password" required />
                    <button class="button">Borrar mi cuenta</button>
                </form>
            </section>
        </div>
    </div>
</x-layout>
