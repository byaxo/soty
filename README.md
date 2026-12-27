<div align="center">

# SOTY (Song Of The Year)

**Tu canción del año, lista para tus historias**

Elige tus cinco canciones, quédate con una, dedícale una frase y súbela a Instagram.<br>
Gratis, sin correo y sin crear cuenta si no quieres.

<img src="docs/inicio.webp" width="100%" alt="Portada de soty: «¿Cuál es tu canción del año?», con un buscador y un móvil que enseña la historia">

[Cómo funciona](#cómo-funciona) &nbsp; [Canciones](#canciones-y-portadas) &nbsp; [Instagram](#subir-a-instagram) &nbsp; [Seguridad](#seguridad) &nbsp; [Por dentro](#por-dentro) &nbsp; [Licencia](#licencia)

</div>

## Cómo funciona

*Soty* viene de *song of the year*. Sirve para cualquier música: lo de siempre, lo último o eso que solo escuchas tú.

<table>
<tr>
<td width="33%" align="center" valign="top">
<b>1. Elige cinco</b><br><br>
<img src="docs/elegir.webp" width="100%" alt="Buscador con una rejilla de portadas y, abajo, las cinco canciones elegidas"><br><br>
Busca y toca una portada. Si no está, créala con tu foto.
</td>
<td width="33%" align="center" valign="top">
<b>2. Ordénalas</b><br><br>
<img src="docs/ordenar.webp" width="100%" alt="Lista de canciones con botones para subirlas, bajarlas y marcar la favorita"><br><br>
Muévelas, y marca la que de verdad es la tuya.
</td>
<td width="33%" align="center" valign="top">
<b>3. Súbela</b><br><br>
<img src="docs/subir.webp" width="100%" alt="Historia terminada con el botón «Subir a story»"><br><br>
«Subir a story» la lleva a Instagram.
</td>
</tr>
</table>

### Dos historias, hechas al momento

Los colores del fondo salen de la portada de tu canción.

| Tu top 5 | Tu canción del año |
| :---: | :---: |
| <img src="docs/historia-top.webp" width="300" alt="Historia con el top 5: la número 1 en grande y las otras cuatro debajo"> | <img src="docs/historia-cancion.webp" width="300" alt="Historia con la portada, el título y la dedicatoria"> |

### Cámbialas a tu gusto

Cinco plantillas, el fondo, el vidrio, todos los textos y hasta el ancho de cada letra, como en el logo.

<img src="docs/editor.webp" width="100%" alt="Editor de historias: a la izquierda, la historia; a la derecha, las plantillas, los fondos y los textos">

### Con cuenta, todos los años y todos los meses

Se guarda todo en tu panel, año a año. Puedes escribir una reseña de cada canción y, además del top del año, hacer uno cada mes: tu *sotm*, *song of the month*. El calendario enseña cada año entero, desde 2023.

<img src="docs/panel.webp" width="100%" alt="Panel con el top 5 del año y el de diciembre">

<img src="docs/calendario.webp" width="100%" alt="Calendario de 2026: cada mes con la portada de su canción y diciembre con el top del mes y el del año">

De esas cinco, una se lleva la dedicatoria:

<img src="docs/favorita.webp" width="100%" alt="Página para elegir la canción del año y dedicarle una frase">

## Qué tiene

- **448.273 canciones** con buscador propio, ampliables a 32 millones.
- **Portadas** de casi todas, y la opción de poner la tuya.
- **Cuentas sin correo**: usuario, contraseña y un código de recuperación.
- **Reseñas y dedicatorias cifradas**, sin anuncios ni rastreadores.
- **App de Android** y web instalable en Android y en iPhone.
- **Accesible**: teclado, lectores de pantalla y cada historia como texto.

## Canciones y portadas

Todo sale de proyectos abiertos:

- **Canciones**: 448.273 de [MusicBrainz](https://musicbrainz.org), ordenadas por oyentes de [ListenBrainz](https://listenbrainz.org). Se buscan en el propio servidor, al instante.
- **Lo que no esté**: las canciones nuevas, raras o mal escritas se preguntan a ListenBrainz, y «Buscar en todo el catálogo» mira en los 32 millones de MusicBrainz.
- **Portadas**: del [Cover Art Archive](https://coverartarchive.org). Se descargan la primera vez que alguien las ve.
- **Lo que falte**: cada persona puede crear una canción con su título, su versión y su portada, o cambiar la de cualquier otra. La foto se recorta en el navegador, que le quita los datos ocultos, y solo la ve quien pueda ver ese top.

## Subir a Instagram

Cada historia tiene un botón «Subir a story»:

| Desde | Qué pasa al pulsarlo |
| --- | --- |
| La app de Android | Se abre Instagram con la imagen |
| El navegador del móvil, Android o iPhone | Se abre el menú de compartir con la imagen: Instagram y, dentro, la historia |
| El ordenador | El botón no sale; se descarga la imagen |

La app de Android es la misma web en su propia ventana, y solo pide permiso de internet.

## Seguridad

| Capa | Qué hay |
| --- | --- |
| Correo | No se pide. La cuenta se recupera con un código de 100 bits, de un solo uso, del que solo se guarda la huella |
| Contraseñas | Argon2id (64 MiB, 4 pasadas), 12 caracteres como mínimo y comprobación contra filtraciones con k-anonimato |
| Acceso | Laravel Fortify, segundo paso TOTP opcional, 5 intentos por minuto por usuario e IP y 20 por IP |
| Sesiones | En base de datos y cifradas; cookie `__Host-` con `Secure`, `HttpOnly` y `SameSite=Lax`; cambiar la contraseña cierra las demás |
| Datos | Reseñas, dedicatorias y portadas propias cifradas con AES-256; cada consulta parte de la persona autenticada |
| Navegador | CSP sin `unsafe-inline` ni terceros, `frame-ancestors 'none'`, HSTS, `nosniff` |
| Buscador | Se busca en el propio servidor. Las portadas solo se piden con identificadores validados y a servidores conocidos, y se comprueba que sean JPEG |
| Portadas propias | Solo JPEG de hasta 200 KB y 1000 px, comprobados en el servidor; van cifradas a la base de datos, sin tocar el disco, y las de otra persona no existen |
| App de Android | Solo permiso de internet; solo navega por tu dominio y por HTTPS; el puente con el móvil solo guarda archivos y abre Instagram; presta cada imagen a una sola app |
| Contenedores | Sin root, sistema de ficheros de solo lectura, sin *capabilities*, `no-new-privileges`, límites de memoria y procesos |
| Base de datos | Red interna sin puertos publicados ni salida a internet; la web usa un rol sin privilegios |
| Claves | Ficheros en `docker/secrets/`, fuera de Git y de las imágenes |

## Accesibilidad

El objetivo es WCAG 2.2 AA. Todo se maneja con teclado, los cambios se anuncian a los lectores de pantalla, y cada historia se puede copiar como texto. La web se adapta a 320 px de ancho (zoom del 400 %), a los colores del sistema y a quien pide menos movimiento, menos transparencia o más contraste.

## Por dentro

Laravel 13, Blade y JavaScript sin framework, sobre PostgreSQL, PHP-FPM y Caddy.

- `app/Support/Period.php`: cuándo se puede editar cada ranking.
- `app/Http/Controllers/RankingController.php`: top 5, favorita e historias.
- `resources/js/type.js`: las letras que llenan portadas, carteles e historias, y los colores de cada canción.
- `resources/js/art.js`: carga las portadas y saca de ellas los colores del fondo.
- `resources/js/glass.js` y `lens.js`: el vidrio de las historias (WebGL) y el de la web (CSS, con refracción solo en Chromium).
- `resources/js/search.js` y `app/Support/Catalog/`: el buscador de canciones. `SongIndex.php` es el buscador propio y `MusicBrainz.php`, el catálogo abierto; `Deezer.php` y `Spotify.php` son las alternativas.
- `app/Support/RecoveryCode.php`: el código que sustituye al correo.
- `resources/js/maker.js`, `tiles.js` y `draft.js`: el recorrido sin cuenta, la rejilla de portadas y lo que se guarda en el navegador.
- `resources/js/cover.js` y `OwnCoverController.php`: las portadas que pone cada persona.
- `resources/js/stories.js` y `templates.js`: las dos historias (1080 × 1920) y sus cinco plantillas.
- `resources/js/editor.js`: el editor de historias. Los cambios se guardan en el navegador.
- `resources/js/phone.js` y `android/`: «Subir a story», desde el navegador y desde la app.

## Licencia

[PolyForm Noncommercial 1.0.0](LICENSE). El código está a la vista: puedes verlo, usarlo, cambiarlo y compartirlo, siempre que mantengas el aviso de autoría. **No se permite ningún uso comercial**, ni del original ni de copias o versiones modificadas.

El catálogo de canciones es de MusicBrainz (CC0). Las portadas, también las de las capturas, son de sus discográficas y artistas. El logo de Spotify es de Spotify.
