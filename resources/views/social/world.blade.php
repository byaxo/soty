@php $user = auth()->user(); @endphp
<x-social title="Mundo" heading="Quién ha hecho más tops en soty. Cuenta cada top 5 completo, sea de un mes o de un año.">
    @if (! $user->ranked)
        <form class="joining glass" method="post" action="{{ route('social.join') }}">
            @csrf
            <p><strong>Tú no sales aquí.</strong> Si entras, los demás verán tu nombre, tu foto y cuántos tops llevas. Tu perfil lo seguirá viendo solo quien tú digas.</p>
            <button class="button">Salir en Mundo</button>
        </form>
    @elseif ($place)
        <p class="mine glass"><x-avatar :user="$user" /><span>Vas en el puesto <strong>{{ $place }}</strong> con {{ $tops }} {{ $tops === 1 ? 'top' : 'tops' }}.</span></p>
    @else
        <div class="joining glass">
            <p><strong>Aún no tienes ningún top completo.</strong> Con el primero ya sales en esta lista.</p>
            <a class="button" href="{{ route('panel') }}">Hacer un top 5</a>
        </div>
    @endif
    @if ($people->isEmpty())
        <div class="empty glass"><h2>Todavía no hay nadie</h2><p>El primer top 5 completo se queda con el puesto 1.</p></div>
    @else
        <x-board :$leaders :$people :$open :$winners :$latest />
    @endif
    @if ($page->hasPages())
        <nav class="pages" aria-label="Más puestos">
            @if (! $page->onFirstPage())<a class="button button--glass" href="{{ $page->previousPageUrl() }}" rel="prev">Puestos anteriores</a>@endif
            @if ($page->hasMorePages())<a class="button button--glass" href="{{ $page->nextPageUrl() }}" rel="next">Puestos siguientes</a>@endif
        </nav>
    @endif
</x-social>
