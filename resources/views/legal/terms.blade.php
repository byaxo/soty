@php $source = app(App\Support\Catalog\Catalog::class)->source(); @endphp
@php $legal = config('soty.legal'); @endphp
<x-layout title="Términos y condiciones" description="Condiciones de uso de soty y tratamiento de tus datos.">
    <article class="sheet sheet--read">
        <div class="prose">
            <h1>Términos y condiciones</h1>
            <p>Última actualización: {{ Carbon\CarbonImmutable::parse($legal['updated_at'])->translatedFormat('j \d\e F \d\e Y') }}</p>

            <h2>Quién está detrás</h2>
            <p>soty es un servicio de {{ $legal['owner'] }}. Puedes escribirnos a {{ $legal['contact'] }}.</p>

            <h2>Qué es soty</h2>
            <p>Una web gratuita, sin anuncios y de código abierto para hacer un top 5 de tus canciones del año y otro de cada mes, escribir reseñas, elegir una favorita, crear imágenes para compartir y ver los tops de tus amigos. El ranking de cada mes se abre el día 1, según la zona horaria de tu cuenta.</p>

            <h2>Tu cuenta</h2>
            <ul>
                <li>Tienes que haber cumplido 14 años.</li>
                <li>Guarda el código que te damos al registrarte: es la única forma de recuperar la cuenta si olvidas la contraseña. Sin él no podemos devolvértela.</li>
                <li>No compartas la contraseña. Si crees que alguien la conoce, cámbiala y cierra las demás sesiones desde tu cuenta.</li>
            </ul>

            <h2>Lo que escribes es tuyo</h2>
            <p>Tus reseñas, dedicatorias e imágenes te pertenecen. Si pones una portada o una foto de perfil, usa una imagen que puedas usar. Solo las usamos para mostrártelas a ti y a quien tú dejes ver tu perfil. Si compartes una historia en Instagram, allí se aplican las condiciones de Instagram. soty no tiene relación con Instagram ni con Meta.</p>
            <p>Los títulos, los nombres de artistas y las portadas pertenecen a sus titulares y solo sirven para identificar las canciones. soty no reproduce ni distribuye música.</p>
            <p>
                @if ($source->isOpen())
                    El catálogo viene de <a href="{{ $source->url() }}" rel="noreferrer">MusicBrainz</a> y <a href="https://listenbrainz.org" rel="noreferrer">ListenBrainz</a>, y las portadas, del <a href="https://coverartarchive.org" rel="noreferrer">Cover Art Archive</a>. Son proyectos abiertos y sin ánimo de lucro con los que soty no tiene ninguna otra relación. Que el archivo sea abierto no hace libres las portadas.
                @else
                    El buscador y las portadas vienen de <a href="{{ $source->url() }}" rel="noreferrer">{{ $source->name() }}</a>, con quien soty no tiene ninguna otra relación.
                @endif
                Si publicas una historia con una portada, lo haces bajo tu responsabilidad.
            </p>

            <h2>Uso correcto</h2>
            <p>No intentes entrar en cuentas ajenas, saturar el servicio, automatizar registros ni usarlo para algo ilegal. Podemos cerrar las cuentas que lo hagan.</p>
            <p>Tu nombre, tu foto, tu texto de perfil y los títulos de tus tops los pueden ver otras personas. No te hagas pasar por nadie, no subas fotos de otros sin su permiso ni pongas nada que insulte, acose o sea ilegal. Si ves un perfil así, escríbenos a {{ $legal['contact'] }} y lo quitaremos.</p>

            <h2>Tus datos</h2>
            <div class="table-scroll" role="region" aria-label="Qué datos guardamos" tabindex="0">
                <table>
                    <thead><tr><th scope="col">Dato</th><th scope="col">Para qué</th><th scope="col">Hasta cuándo</th></tr></thead>
                    <tbody>
                        <tr><td>Usuario, nombre y zona horaria</td><td>Tu cuenta, tu firma en las historias y las fechas del ranking mensual</td><td>Hasta que borres la cuenta</td></tr>
                        <tr><td>Huellas de la contraseña y del código de recuperación, y clave del segundo paso</td><td>Comprobar que eres tú</td><td>Hasta que borres la cuenta</td></tr>
                        <tr><td>Rankings, reseñas, dedicatorias y portadas que pongas tú</td><td>Mostrártelos, crear tus historias y enseñar tus tops a quien tú elijas</td><td>Hasta que borres la cuenta</td></tr>
                        <tr><td>Foto, texto y canción de perfil</td><td>Tu perfil en Social. Son opcionales</td><td>Hasta que los quites o borres la cuenta</td></tr>
                        <tr><td>Amigos y solicitudes</td><td>Saber quién puede ver tu perfil</td><td>Hasta que los quites o cualquiera de los dos borre la cuenta</td></tr>
                        <tr><td>El top 5 que haces sin cuenta</td><td>Que sigas donde lo dejaste. No sale de tu navegador</td><td>Hasta que lo borres con «Empezar de nuevo»</td></tr>
                        <tr><td>Los cambios que haces al personalizar una historia</td><td>Que la encuentres como la dejaste. No salen de tu navegador</td><td>Hasta que borres los datos de la web en tu navegador</td></tr>
                        <tr><td>Lo que escribes en el buscador</td><td>Encontrar la canción{{ $source->isOpen() ? '. Solo sale de aquí si no la tenemos o si pides buscar en todo el catálogo, y sin decir quién la busca' : " en {$source->name()}, sin decirle quién la busca" }}</td><td>Como mucho un día, sin relacionarlo contigo</td></tr>
                        <tr><td>IP y navegador de cada sesión</td><td>Mantener y proteger la sesión</td><td>Hasta que salgas o poco después de que caduque</td></tr>
                    </tbody>
                </table>
            </div>
            <p>Los tratamos para prestarte el servicio que pides al registrarte y, en el caso de la IP, por nuestro interés legítimo en protegerlo. No vendemos datos ni los usamos para publicidad.</p>
            <p>Desde tu cuenta puedes corregir tus datos, descargarlos y borrarlos sin pedir permiso. Para cualquier otro derecho (oposición, limitación) escríbenos. También puedes reclamar ante la Agencia Española de Protección de Datos.</p>

            <h2>Cookies</h2>
            <p>Solo usamos las imprescindibles: una de sesión, una que evita formularios falsificados y, si lo pides, una para mantener la sesión 30 días. No hay cookies de analítica ni de publicidad, y por eso no verás un aviso de cookies.</p>

            <h2>Seguridad</h2>
            <p>La página <a href="{{ route('security') }}">Cómo protegemos tu cuenta</a> explica cómo guardamos la contraseña y las sesiones, y qué medidas aplicamos.</p>

            <h2>Disponibilidad y responsabilidad</h2>
            <p>Hacemos lo posible para que soty funcione siempre, pero puede haber cortes. Descarga tus datos si quieres conservar una copia. Nada de lo que dice esta página limita los derechos que te reconoce la ley como consumidor.</p>

            <h2>Cambios</h2>
            <p>Si cambiamos algo importante, lo anunciaremos en esta web antes de que se aplique. Si no estás de acuerdo, puedes borrar la cuenta.</p>

            <h2>Ley aplicable</h2>
            <p>Se aplica la ley española. Si eres consumidor, puedes acudir a los tribunales de tu domicilio.</p>
        </div>
    </article>
</x-layout>
