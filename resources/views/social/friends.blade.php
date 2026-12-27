<x-social title="Amigos" heading="Añade a alguien por su usuario y podréis ver los tops del otro.">
    <div class="friends">
        <form class="friends__add glass" method="post" action="{{ route('friends.store') }}">
            @csrf
            <div class="field">
                <label for="username">Usuario de tu amigo</label>
                <input class="input" id="username" name="username" value="{{ is_string(old('username')) ? old('username') : '' }}" maxlength="31" autocomplete="off" autocapitalize="none" spellcheck="false" required @error('username') aria-invalid="true" aria-describedby="username-error" @enderror>
            </div>
            <button class="button">Añadir amigo</button>
            @error('username')<p class="error" id="username-error">{{ $message }}</p>@enderror
            <p class="hint">El tuyo es <strong>{{ '@'.auth()->user()->username }}</strong>.</p>
        </form>
        @if ($requests->isNotEmpty() || $sent->isNotEmpty())
            <section class="asks glass">
                <h2>Solicitudes</h2>
                <ul>
                    @foreach ($requests as $request)
                        <li>
                            <a href="{{ route('social.show', $request->user) }}"><x-avatar :user="$request->user" /><span><strong>{{ $request->user->name }}</strong><small>Quiere ser tu amigo</small></span></a>
                            <form method="post" action="{{ route('friends.accept', $request->user) }}">@csrf @method('put')<button class="button button--small">Aceptar<span class="sr-only"> a {{ $request->user->name }}</span></button></form>
                            <form method="post" action="{{ route('friends.destroy', $request->user) }}">@csrf @method('delete')<button class="button button--quiet button--small">Rechazar<span class="sr-only"> a {{ $request->user->name }}</span></button></form>
                        </li>
                    @endforeach
                    @foreach ($sent as $request)
                        <li>
                            <a href="{{ route('social.show', $request->friend) }}"><x-avatar :user="$request->friend" /><span><strong>{{ $request->friend->name }}</strong><small>Aún no ha contestado</small></span></a>
                            <form method="post" action="{{ route('friends.destroy', $request->friend) }}">@csrf @method('delete')<button class="button button--quiet button--small">Cancelar<span class="sr-only"> la solicitud a {{ $request->friend->name }}</span></button></form>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
    @if ($people->isEmpty())
        <div class="empty glass">
            <h2>Aquí saldréis tus amigos y tú</h2>
            <p>Por orden de tops hechos, y con el último de cada uno a la vista. Pide a alguien su usuario o búscalo en Mundo.</p>
            <a class="button" href="{{ route('social.world') }}">Ver Mundo</a>
        </div>
    @else
        <x-board :$leaders :$people :$open :$winners :$latest />
    @endif
</x-social>
