@php $source = app(App\Support\Catalog\Catalog::class)->source(); @endphp
<x-layout title="Seguridad" description="Cómo guarda soty tu contraseña y tus sesiones, y qué medidas protegen tu cuenta.">
    <article class="sheet sheet--read">
        <div class="prose">
            <h1>Cómo protegemos tu cuenta</h1>
            <p class="lead">Qué guardamos cuando te registras, qué pasa cuando entras y qué hay puesto para que nadie más lo haga.</p>

            <h2>Tu contraseña</h2>
            <p>No la guardamos. Al crear la cuenta calculamos con ella una huella mediante <strong>Argon2id</strong>, un algoritmo pensado para que probar contraseñas a lo bruto salga caro en tiempo y memoria. Cada huella lleva un añadido aleatorio, así que dos personas con la misma contraseña tienen huellas distintas.</p>
            <p>Cuando entras, repetimos el cálculo y comparamos. Por eso podemos darte una contraseña nueva, pero nunca decirte cuál tenías.</p>
            <p>Pedimos al menos 12 caracteres y rechazamos las contraseñas que ya aparecen en filtraciones de otras webs. Para saberlo consultamos el servicio Have I Been Pwned enviándole solo los cinco primeros caracteres de una huella SHA-1. Ni tu contraseña ni tu usuario salen de aquí.</p>

            <h2>No te pedimos el correo</h2>
            <p>Para crear una cuenta basta un usuario y una contraseña. Lo que no tenemos no se puede filtrar, vender ni usar para mandarte publicidad.</p>
            <p>A cambio, te damos un <strong>código de recuperación</strong> de 20 letras y números, imposible de adivinar. Si olvidas la contraseña, es la única forma de volver a entrar. Lo enseñamos una vez, guardamos solo su huella y deja de servir en cuanto lo usas: entonces te damos otro.</p>

            <h2>Qué pasa cuando entras</h2>
            <ul>
                <li>Creamos una sesión en nuestra base de datos, con su contenido cifrado, y tu navegador guarda una cookie cifrada que solo contiene su identificador.</li>
                <li>Esa cookie no se puede leer desde JavaScript, solo viaja por HTTPS y no se envía en formularios que vengan de otras webs.</li>
                <li>El identificador cambia cada vez que entras, para que nadie pueda reutilizar uno anterior.</li>
                <li>La sesión caduca tras {{ intdiv(config('session.lifetime'), 60) }} horas sin actividad. Si marcas «Mantener la sesión», el dispositivo te recuerda 30 días.</li>
                <li>Junto a la sesión anotamos la dirección IP y el tipo de navegador. Desaparecen al salir, al borrar la cuenta o poco después de caducar la sesión.</li>
            </ul>

            <h2>Contra quien intente entrar por ti</h2>
            <ul>
                <li>Tras 5 intentos fallidos en un minuto con el mismo usuario, hay que esperar. También limitamos los intentos por conexión.</li>
                <li>Puedes activar un <strong>segundo paso</strong>: además de la contraseña, un código que cambia cada 30 segundos en tu móvil. La clave de ese código se guarda cifrada.</li>
                <li>Al cambiar la contraseña se cierran tus demás sesiones. También puedes cerrarlas cuando quieras desde tu cuenta.</li>
                <li>Al recuperar la cuenta se cierran todas sus sesiones. Si el código no vale, respondemos lo mismo exista o no el usuario.</li>
                <li>Volvemos a pedir la contraseña antes de tocar el segundo paso, cambiar el código de recuperación, descargar tus datos o borrar la cuenta.</li>
            </ul>

            <h2>Si no tienes cuenta</h2>
            <p>El top 5 que haces sin cuenta se guarda solo en tu navegador, no en nuestro servidor. Quien use el mismo navegador puede verlo: bórralo con «Empezar de nuevo» si el equipo no es tuyo. Si después creas una cuenta, tú decides si lo guardas en ella.</p>

            <h2>Lo que escribes</h2>
            <p>Las reseñas y las dedicatorias se cifran con AES-256 antes de guardarse. Los títulos, los artistas, tu usuario y tu nombre se guardan sin ese cifrado adicional, porque la web los necesita para funcionar.</p>
            <p>Si pones tú la portada de una canción, la foto se recorta en tu navegador y pierde ahí los datos ocultos, como el lugar donde se hizo. Con cuenta se guarda cifrada, y la ve quien pueda ver ese top. Sin cuenta no sale de tu dispositivo.</p>
            <p>Las historias se dibujan en tu navegador: la imagen no pasa por nuestro servidor y solo se comparte si tú lo haces. Con «Subir a story», pasa a Instagram dentro de tu propio móvil.</p>
            <p>Lo que cambias con «Personalizar» se guarda solo en tu navegador y no toca tu top 5. La foto que pongas de fondo no sale de tu dispositivo y se olvida al cerrar la página.</p>

            <h2>Quién ve tu perfil</h2>
            <ul>
                <li>Tú eliges quién ve tus tops: cualquiera con cuenta en soty, solo tus amigos o nadie. Si no cambias nada, solo tus amigos.</li>
                <li>Las reseñas y las dedicatorias no se enseñan a nadie si no lo activas tú.</li>
                <li>Tu nombre, tu usuario y tu foto de perfil los ve cualquiera con cuenta que entre en tu perfil, aunque sea privado.</li>
                <li>En Mundo salen tu nombre, tu foto y cuántos tops llevas. Puedes dejar de salir desde «Editar perfil». Si ya tenías cuenta antes de que existiera Mundo, no sales hasta que lo pidas.</li>
                <li>Sin cuenta no se ve ningún perfil, y los buscadores no llegan a ellos.</li>
            </ul>

            <h2>Cuando buscas una canción</h2>
            @if ($source->isOpen())
                <p>El catálogo está en nuestro propio servidor: es una copia de <a href="{{ $source->url() }}" rel="noreferrer">MusicBrainz</a>, una base de datos abierta que mantienen voluntarios. Lo normal es que tu búsqueda no salga de aquí.</p>
                <p>Solo si no encontramos la canción, o si pulsas «Buscar en todo el catálogo», preguntamos a ListenBrainz y a MusicBrainz. Las portadas las traemos del Cover Art Archive. Todo eso lo hace nuestro servidor, no tu navegador: a ellos les llega el texto buscado o el disco, sin tu usuario ni tu IP.</p>
            @else
                <p>El buscador y las portadas son de {{ $source->name() }}, pero tu navegador no habla con ellos: pregunta nuestro servidor. A {{ $source->name() }} solo le llega el texto que buscas y la portada que pides, sin tu usuario ni tu IP. Guardamos qué canción elegiste, no su portada.</p>
            @endif
            <p>No te pedimos que vincules ninguna cuenta de música.</p>

            <h2>La propia web</h2>
            <ul>
                <li>Todo va por HTTPS.</li>
                <li>El navegador solo tiene permiso para ejecutar código de esta web. No cargamos anuncios, analítica, fuentes ni botones de terceros.</li>
                <li>Ninguna otra página puede incrustar soty para engañarte con un clic, ni enviar formularios en tu nombre.</li>
                <li>La base de datos no está conectada a internet y cada parte del sistema funciona con los permisos mínimos.</li>
            </ul>

            <h2>Lo que no podemos prometer</h2>
            <p>Ninguna web es invulnerable. Si hubiera una brecha que afectase a tus datos, lo avisaríamos en esta web y lo comunicaríamos a la autoridad de protección de datos cuando la ley lo exija. Lo que más ayuda por tu parte es una contraseña que no uses en otro sitio y el segundo paso activado.</p>
            <p>¿Has encontrado un fallo de seguridad? Escríbenos a {{ config('soty.legal.contact') }}.</p>
        </div>
    </article>
</x-layout>
