<x-layout :title="$ranking ? $ranking->title : 'Nuevo top a medida'" :songs="$ranking?->songs">
    <div class="sheet">
        <div class="page-head">
            <h1>{{ $ranking ? 'Editar top a medida' : 'Nuevo top a medida' }}</h1>
            <p class="lead">Cinco canciones sobre lo que quieras. Sale en tu perfil, pero no suma en Mundo.</p>
        </div>
        <x-songs-form :action="$ranking ? route('social.custom.update', $ranking->key()) : route('social.custom.store')" :method="$ranking ? 'put' : 'post'" :$rows :$source>
            <div class="page-head custom-title">
                <x-field name="title" label="Título" :value="$ranking?->title" maxlength="40" required placeholder="Para conducir de noche" autocomplete="off" />
            </div>
        </x-songs-form>
        @if ($ranking)
            <form class="keep" method="post" action="{{ route('social.custom.destroy', $ranking->key()) }}">
                @csrf @method('delete')
                <h2>Borrar este top</h2>
                <p>Se borran sus canciones y sus reseñas. No se puede deshacer.</p>
                <button class="button button--quiet">Borrar top</button>
            </form>
        @endif
    </div>
</x-layout>
