@php $source = app(App\Support\Catalog\Catalog::class)->name(); @endphp
@php $legal = config('soty.legal'); @endphp
<x-layout title="Términos y condiciones" description="Condiciones de uso de soty y tratamiento de tus datos.">
    <article class="sheet sheet--read">
        <div class="prose">
            <h1>Términos y condiciones</h1>
            <p>Última actualización: {{ Carbon\CarbonImmutable::parse($legal['updated_at'])->translatedFormat('j \d\e F \d\e Y') }}</p>

            <h2>Quién está detrás</h2>
            <p>soty es un servicio de {{ $legal['owner'] }}. Puedes escribirnos a {{ $legal['contact'] }}.</p>

            <h2>Qué es soty</h2>
            <p>Una web gratuita para hacer un top 5 de tus canciones del año y otro de cada mes, escribir reseñas, elegir una favorita y crear imágenes para compartir. El ranking mensual solo se puede editar los dos últimos días de cada mes, según la zona horaria de tu cuenta.</p>

            <h2>Tu cuenta</h2>
            <ul>
                <li>Tienes que haber cumplido 14 años.</li>
                <li>Usa un correo tuyo: es la única forma de recuperar la cuenta.</li>
                <li>No compartas la contraseña. Si crees que alguien la conoce, cámbiala y cierra las demás sesiones desde tu cuenta.</li>
            </ul>

            <h2>Lo que escribes es tuyo</h2>
            <p>Tus reseñas, dedicatorias e imágenes te pertenecen. Solo las usamos para mostrártelas a ti. Si compartes una historia en Instagram, allí se aplican las condiciones de Instagram. soty no tiene relación con Instagram ni con Meta.</p>
            <p>Los títulos, los nombres de artistas y las portadas pertenecen a sus titulares y solo sirven para identificar las canciones. soty no reproduce ni distribuye música.</p>
            <p>El buscador y las portadas vienen de <a href="https://www.{{ Str::lower($source) }}.com" rel="noreferrer">{{ $source }}</a>, con quien soty no tiene ninguna otra relación. Si publicas una historia con una portada, lo haces bajo tu responsabilidad.</p>

            <h2>Uso correcto</h2>
            <p>No intentes entrar en cuentas ajenas, saturar el servicio, automatizar registros ni usarlo para algo ilegal. Podemos cerrar las cuentas que lo hagan.</p>

            <h2>Tus datos</h2>
            <div class="table-scroll">
                <table>
                    <thead><tr><th scope="col">Dato</th><th scope="col">Para qué</th><th scope="col">Hasta cuándo</th></tr></thead>
                    <tbody>
                        <tr><td>Nombre, correo y zona horaria</td><td>Tu cuenta, tu firma en las historias y las fechas del ranking mensual</td><td>Hasta que borres la cuenta</td></tr>
                        <tr><td>Huella de la contraseña y clave del segundo paso</td><td>Comprobar que eres tú</td><td>Hasta que borres la cuenta</td></tr>
                        <tr><td>Rankings, reseñas y dedicatorias</td><td>Mostrártelos y crear tus historias</td><td>Hasta que borres la cuenta</td></tr>
                        <tr><td>El top 5 que haces sin cuenta</td><td>Que sigas donde lo dejaste. No sale de tu navegador</td><td>Hasta que lo borres con «Empezar de nuevo»</td></tr>
                        <tr><td>Lo que escribes en el buscador</td><td>Encontrar la canción en {{ $source }}, sin decirle quién la busca</td><td>Un día, sin relacionarlo contigo</td></tr>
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
            <p>Si cambiamos algo importante, te avisaremos antes de que se aplique. Si no estás de acuerdo, puedes borrar la cuenta.</p>

            <h2>Ley aplicable</h2>
            <p>Se aplica la ley española. Si eres consumidor, puedes acudir a los tribunales de tu domicilio.</p>
        </div>
    </article>
</x-layout>
