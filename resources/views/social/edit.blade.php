@php $seen = old('visibility', $user->visibility); $anthem = $user->anthem; @endphp
<x-layout title="Editar perfil" :songs="$user->anthemSong() ? [$user->anthemSong()] : null">
    <div class="sheet sheet--read">
        <div class="page-head"><h1>Editar perfil</h1></div>
        <form class="sections" method="post" action="{{ route('social.update') }}" data-profile>
            @csrf @method('put')
            <section>
                <h2>Quién lo ve</h2>
                <div>
                    <fieldset class="audience">
                        <legend class="sr-only">Quién puede entrar en tu perfil</legend>
                        @foreach (['todos' => ['Todo el mundo', 'Cualquiera con cuenta en soty puede entrar y ver tus tops.'], 'amigos' => ['Solo amigos', 'Los demás verán que existes, pero no tus tops.'], 'nadie' => ['Nadie', 'Tus tops solo los ves tú.']] as $value => [$name, $text])
                            <label><input type="radio" name="visibility" value="{{ $value }}" @checked($seen === $value)><span><strong>{{ $name }}</strong><small>{{ $text }}</small></span></label>
                        @endforeach
                    </fieldset>
                    @error('visibility')<p class="error">{{ $message }}</p>@enderror
                    <p class="hint">En tus tops se ven también las portadas que hayas puesto tú.</p>
                    <label class="check"><input type="checkbox" name="shows_reviews" value="1" @checked(old('_token') ? old('shows_reviews') : $user->shows_reviews)><span>Enseñar también mis reseñas y dedicatorias a quien pueda entrar</span></label>
                    <label class="check"><input type="checkbox" name="ranked" value="1" @checked(old('_token') ? old('ranked') : $user->ranked)><span>Salir en Mundo: tu nombre, tu usuario, tu foto y cuántos tops llevas</span></label>
                </div>
            </section>
            <section>
                <h2>Tú</h2>
                <div>
                    <div class="portrait">
                        <span class="avatar"><img alt="" data-avatar-image @if ($user->avatar) src="{{ route('covers.own.show', $user->avatar) }}" @else hidden @endif><span class="portrait__none" data-avatar-none @if ($user->avatar) hidden @endif><x-icon name="user" /></span></span>
                        <input type="hidden" name="avatar" value="{{ $user->avatar }}" data-avatar-input>
                        <x-photo data-avatar-photo />
                        <button class="button button--quiet button--small" type="button" data-avatar-remove @if (! $user->avatar) hidden @endif>Quitar foto</button>
                    </div>
                    <p class="hint" role="status" data-avatar-status>La foto la ve cualquiera con cuenta, aunque tu perfil sea privado.</p>
                    @error('avatar')<p class="error">{{ $message }}</p>@enderror
                    <x-field name="name" label="Nombre" :value="$user->name" maxlength="40" autocomplete="nickname" required hint="También es la firma de tus historias." />
                    <div class="field">
                        <label for="bio">Sobre ti</label>
                        <textarea class="input" id="bio" name="bio" maxlength="160" rows="3" data-count="bio-count" placeholder="Qué escuchas, dónde te vemos en los conciertos…" @error('bio') aria-invalid="true" @enderror>{{ is_string(old('bio', $user->bio)) ? old('bio', $user->bio) : '' }}</textarea>
                        <small id="bio-count">Hasta 160 caracteres</small>
                        @error('bio')<p class="error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>
            <section>
                <h2>Canción de perfil</h2>
                <div class="field">
                    <label for="anthem">Busca la canción</label>
                    <input class="input" id="anthem" name="anthem_title" value="{{ is_string(old('anthem_title', $anthem['title'] ?? '')) ? old('anthem_title', $anthem['title'] ?? '') : '' }}" maxlength="120" autocomplete="off" data-anthem data-search="{{ route('songs.search', absolute: false) }}" data-source="{{ $source }}" aria-describedby="anthem-chosen">
                    <input type="hidden" name="anthem_artist" value="{{ old('anthem_artist', $anthem['artist'] ?? '') }}" data-anthem-artist>
                    <input type="hidden" name="anthem_cover" value="{{ old('anthem_cover', $anthem['cover'] ?? '') }}" data-anthem-cover>
                    <small id="anthem-chosen" role="status" data-anthem-status>{{ $anthem ? "De {$anthem['artist']}. Sus colores tiñen tu perfil." : 'Sale en tu cabecera y sus colores tiñen el fondo. Déjalo vacío si no quieres.' }}</small>
                    @error('anthem_artist')<p class="error">{{ $message }}</p>@enderror
                </div>
            </section>
            <div class="savebar actions">
                <button class="button">Guardar perfil</button>
                <a href="{{ route('social.profile') }}">Volver sin guardar</a>
            </div>
        </form>
    </div>
</x-layout>
