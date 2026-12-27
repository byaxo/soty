@php
    // De un perfil cerrado solo se ven el nombre, la foto y, si sale en Mundo, cuántos tops lleva.
    $anthem = $open ? $user->anthemSong() : null;
    // Sin canción de perfil, el color lo pone lo primero que tenga fijado o su último top.
    $front = $pinned->first() ?? $years->first()?->first() ?? $custom->first();
    $songs = $anthem ? collect([$anthem]) : $front?->songs;
    $component = $mine ? 'social' : 'layout';
@endphp
<x-dynamic-component :$component :title="$mine ? 'Tu perfil' : $user->name" :$songs :index="$anthem ? 0 : ($front?->winner_position ?? 1) - 1">
    <article @class(['profile', 'social' => ! $mine])>
        <header class="profile__head glass" data-lens>
            <x-avatar :$user />
            <div class="profile__who">
                @if (! $mine)<h1 class="sr-only">{{ $user->name }}</h1>@else<h2 class="sr-only">{{ $user->name }}</h2>@endif
                <canvas class="profile__name" aria-hidden="true" data-letters="{{ $user->name }}" data-phase="{{ strlen($user->username) }}"></canvas>
                <p class="profile__user">{{ '@'.$user->username }}</p>
                @if ($open && $user->bio)<p class="profile__bio">{{ $user->bio }}</p>@endif
                <ul class="profile__facts">
                    @if ($count !== null)<li><strong>{{ $count }}</strong> {{ $count === 1 ? 'top' : 'tops' }}</li>@endif
                    @if ($place)<li>Puesto <strong>{{ $place }}</strong> del mundo</li>@endif
                </ul>
            </div>
            @if ($anthem)
                <p class="anthem" data-covers><x-cover :song="$anthem" /><span><small>Canción de perfil</small><strong>{{ $anthem->title }}</strong><span>{{ $anthem->artist }}</span></span></p>
            @endif
            <div class="profile__actions actions">
                @if ($mine)
                    <a class="button" href="{{ route('social.edit') }}">Editar perfil</a>
                    <button class="button button--glass" type="button" data-copy="{{ route('social.show', $user, false) }}" hidden>Copiar enlace</button>
                    <p class="profile__seen"><x-icon :name="$user->visibility === 'todos' ? 'people' : 'lock'" />{{ match ($user->visibility) { 'todos' => 'Lo ve cualquiera con cuenta en soty', 'amigos' => 'Lo ven tus amigos', default => 'Solo lo ves tú' } }}</p>
                @elseif ($friendship?->accepted_at)
                    <form method="post" action="{{ route('friends.destroy', $user) }}">@csrf @method('delete')<button class="button button--glass">Dejar de ser amigos</button></form>
                @elseif ($friendship?->friend_id === auth()->id())
                    <form method="post" action="{{ route('friends.accept', $user) }}">@csrf @method('put')<button class="button">Aceptar solicitud</button></form>
                    <form method="post" action="{{ route('friends.destroy', $user) }}">@csrf @method('delete')<button class="button button--glass">Rechazar</button></form>
                @elseif ($friendship)
                    <form method="post" action="{{ route('friends.destroy', $user) }}">@csrf @method('delete')<button class="button button--glass">Cancelar solicitud</button></form>
                @else
                    <form method="post" action="{{ route('friends.store') }}">@csrf<input type="hidden" name="username" value="{{ $user->username }}"><button class="button">Añadir amigo</button></form>
                @endif
            </div>
            @error('username')<p class="error">{{ $message }}</p>@enderror
        </header>

        @if (! $open)
            <div class="empty glass">
                <x-icon name="lock" />
                <h2>Este perfil es privado</h2>
                <p>{{ $user->visibility === 'amigos' ? "Solo lo ven los amigos de $user->name." : "$user->name ha preferido no enseñar sus tops." }}</p>
            </div>
        @endif

        @php($slot = $mine && $pinned->count() < 3 && ($custom->isNotEmpty() || $pinned->isNotEmpty()))
        @if ($pinned->isNotEmpty() || $slot)
            <section>
                <h2>Fijados</h2>
                <ul class="pins">
                    @foreach ($pinned as $ranking)
                        <li>
                            <a href="{{ route('social.top', [$user, $ranking->key()]) }}">
                                <canvas class="poster" aria-hidden="true" data-poster="{{ json_encode($ranking->songs->map->card()) }}"></canvas>
                                <strong>{{ $ranking->label() }}</strong>
                            </a>
                        </li>
                    @endforeach
                    @if ($slot)
                        <li class="pins__slot"><x-icon name="pin" /><strong>{{ $pinned->isEmpty() ? 'Fija tu primer top' : 'Fija otro top' }}</strong><small>Pulsa la chincheta en cualquiera de tus tops y saldrá aquí. Caben tres.</small></li>
                    @endif
                </ul>
            </section>
        @endif

        @if ($mine || $custom->isNotEmpty())
            <section>
                <h2>Tops a medida</h2>
                <ul class="shelf">
                    @foreach ($custom as $ranking)<x-top-card :$user :$ranking :$mine />@endforeach
                    @foreach ($unfinished as $ranking)
                        <li class="top-card glass"><a href="{{ route('social.custom.edit', $ranking->key()) }}"><strong>{{ $ranking->title }}</strong><span class="top-card__covers" data-covers>@foreach ($ranking->songs as $song)<x-cover :song="$song" />@endforeach</span><small>{{ $ranking->songs->count() }} de 5 canciones. Seguir</small></a></li>
                    @endforeach
                    @if ($mine)
                        <li><a class="top-card top-card--new" href="{{ route('social.custom.create') }}"><x-icon name="plus" /><strong>Crear top a medida</strong><small>Tú pones el título: «Para conducir de noche», «Las de mi hermana»…</small></a></li>
                    @endif
                </ul>
            </section>
        @endif

        @foreach ($years as $year => $rankings)
            <section>
                <h2>{{ $year }}</h2>
                <ul class="shelf">@foreach ($rankings as $ranking)<x-top-card :$user :$ranking :$mine />@endforeach</ul>
            </section>
        @endforeach

        @if ($open && $years->isEmpty() && ! $mine)
            <div class="empty glass"><h2>Aún no hay tops</h2><p>Cuando {{ $user->name }} complete uno, saldrá aquí.</p></div>
        @elseif ($mine && $years->isEmpty())
            <div class="empty glass"><h2>Tus tops saldrán aquí</h2><p>Cada top 5 que completes en el panel se añade solo a tu perfil.</p><a class="button" href="{{ route('panel') }}">Ir al panel</a></div>
        @endif
        <x-credit :songs="$pinned->concat($custom)->concat($years->flatten(1))->flatMap->songs->push($anthem)->filter()->unique('cover')" />
    </article>
</x-dynamic-component>
