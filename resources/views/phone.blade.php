@php $apk = is_file(config('soty.apk')); @endphp
<x-layout title="soty en el móvil" description="Instala soty en tu móvil y sube tu canción del año a tus historias de Instagram.">
    <article class="sheet sheet--read">
        <div class="prose">
            <h1>soty en el móvil</h1>
            <p class="lead">Tenla junto a tus otras apps y sube tu canción a una historia sin guardar la imagen antes.</p>

            <h2>En Android</h2>
            @if ($apk)
                <p>En la app, «Subir a story» abre Instagram con la imagen {{ config('soty.instagram') ? 'ya puesta en la historia' : 'y solo tienes que elegir tu historia' }}.</p>
                <p class="actions"><a class="button" href="{{ route('app.download') }}" download>Descargar la app</a></p>
                <ol>
                    <li>Abre el archivo <strong>soty.apk</strong> cuando termine de bajar.</li>
                    <li>Android avisará de que no viene de Play Store. Deja que tu navegador instale apps: solo hace falta esta vez.</li>
                    <li>Abre soty y entra con tu cuenta de siempre.</li>
                </ol>
                <p>Solo pide permiso para usar internet. No puede ver tus fotos, tus contactos ni tu ubicación, y la imagen de tu historia pasa a Instagram dentro de tu móvil, sin salir a ningún servidor nuestro.</p>
                <h2>Sin instalar la app</h2>
            @endif
            <p>En Chrome, abre el menú y elige «Añadir a pantalla de inicio». «Subir a story» abre el menú de compartir de tu móvil: elige Instagram y, dentro, tu historia.</p>

            <h2>En iPhone</h2>
            <p>En Safari, pulsa el botón de compartir y elige «Añadir a pantalla de inicio». «Subir a story» abre el menú de compartir: elige Instagram y, dentro, tu historia.</p>
        </div>
    </article>
</x-layout>
