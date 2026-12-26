# soty

*Song of the year.* Haz el top 5 de tus canciones del año, escribe una reseña de cada una, elige la favorita, dedícale una frase y crea dos historias de Instagram. No hace falta cuenta: en `/crear` cualquiera lo hace en su navegador. Con cuenta se guarda y, los dos últimos días de cada mes, se abre además un top 5 mensual: la *sotm*.

Gratis de principio a fin: sin claves, sin correo, sin servicios de pago y sin tope de usuarios. Laravel 13, Blade y JavaScript sin framework; PostgreSQL, PHP-FPM y Caddy en Docker.

## Arrancar con Docker

```sh
./docker/setup.sh              # genera las claves y un .env (solo la primera vez)
docker compose up -d --build
```

Abre <https://localhost>. El certificado local es autofirmado, así que el navegador avisará la primera vez.

Para probar el ranking mensual cualquier día, pon `SOTY_MONTHLY_ALWAYS_OPEN=true` en `.env` y repite `docker compose up -d`.

### En una Raspberry Pi

Sirve cualquiera con sistema de **64 bits** (Raspberry Pi 3 o posterior; mejor con 2 GB o más). Los pasos son los mismos. La primera construcción es la única lenta, porque compila PHP y prepara el buscador.

**Si los puertos 80 y 443 están libres.** Apunta el dominio a tu casa, abre los dos puertos en el router y pon en `.env`:

```sh
DOMAIN=tudominio.com
BIND=0.0.0.0
```

Caddy obtiene y renueva el certificado solo. Valen los dominios gratuitos, como los de DuckDNS.

**Si ya tienes un proxy o un túnel que pone el HTTPS** (Nginx Proxy Manager, Traefik, Cloudflare Tunnel, Tailscale Funnel…):

```sh
DOMAIN=tudominio.com
SITE_ADDRESS=:8080
TRUSTED_PROXIES=private_ranges
HTTP_PORT=8088
HTTPS_PORT=8449
```

Apunta el proxy a `http://127.0.0.1:8088` y que conserve la cabecera `Host`. Si corre en otra máquina o en otro contenedor, cambia `BIND` por la IP de la Raspberry en tu red, pero **no abras ese puerto en el router**: quien llegase por ahí podría falsear su IP y saltarse los límites de intentos.

### Antes de abrirla al público

1. Rellena `SOTY_LEGAL_OWNER` y `SOTY_LEGAL_CONTACT`: salen en los términos. El contacto puede ser un perfil o una página, no hace falta que sea un correo.
2. Guarda copia de `docker/secrets/app_key` **fuera de la Raspberry**. Sin esa clave no se pueden leer las reseñas, las dedicatorias, las portadas propias ni los segundos pasos.
3. Haz copias de la base de datos (abajo). Las tarjetas SD se estropean.

Copia de seguridad de la base de datos:

```sh
docker compose exec -T db sh -c 'PGPASSWORD=$(cat /run/secrets/db_password) pg_dump -U soty soty' > copia.sql
```

## Canciones y portadas

Todo sale de proyectos abiertos, sin claves, sin cuentas y sin tope de usuarios:

- **Canciones**: 448.273 de [MusicBrainz](https://musicbrainz.org), que es de dominio público (CC0): las más escuchadas, ordenadas por oyentes de [ListenBrainz](https://listenbrainz.org). Van dentro del repositorio (`database/catalog/songs.tsv.gz`) y se buscan en tu servidor, al instante y sin internet.
- **Discografías enteras** de Skrillex, ISOxo, Knock2, ISOKNOCK, The Prodigy, Queens of the Stone Age y Kanye West, con remixes, directos y colaboraciones. La lista está en `FAVOURITES`, en `tools/catalog.py`. Con «Ver más» se recorren enteras.
- **Lo que no esté**: las canciones nuevas, raras o mal escritas se preguntan a ListenBrainz en el momento.
- **Todo lo demás**: el botón «Buscar en todo el catálogo» mira en MusicBrainz entero, unos 32 millones de canciones. Tarda dos o tres segundos. MusicBrainz admite una consulta por segundo para toda la web, y agradece que `SOTY_AGENT` lleve un contacto.
- **Portadas**: del [Cover Art Archive](https://coverartarchive.org). Se descargan la primera vez que alguien las ve y se guardan, hasta 1 GB.
- **Lo que falte**: cada persona puede crear una canción con su título, su versión y su portada, y poner o cambiar la portada de cualquier otra. La foto se recorta a 800 px en el navegador, que le quita los datos ocultos. Sin cuenta no sale del dispositivo; con cuenta se guarda cifrada en la base de datos y solo la ve su dueño.

### Tener los 32 millones en tu servidor

Es opcional, y gratis. Con la web en marcha:

```sh
docker compose exec -d app soty-canciones               # en segundo plano
docker compose exec app cat /srv/songs/progreso.txt     # cómo va
```

Descarga el volcado público de MusicBrainz (2,4 GB), comprueba que ha llegado entero y crea un segundo buscador que va detrás del de las más escuchadas. Ocupa 2,6 GB al terminar y pide 9 GB libres mientras trabaja. En una Raspberry puede tardar un par de horas, casi todo por la tarjeta. La web sigue funcionando, y si se corta basta con repetir la orden: la descarga sigue por donde iba. Para ponerlo al día, repítela cuando quieras.

De estas canciones no se sabe de antemano si el disco tiene portada. Si no la tiene, se puede poner una.

Para poner el catálogo al día, por ejemplo una vez al año: `python3 tools/catalog.py CARPETA` (ver las instrucciones dentro), `php artisan catalog:build` y reconstruir la imagen.

Los datos son libres; las portadas, no: son de sus discográficas y artistas, vengan de donde vengan. Enseñarlas para identificar una canción es lo habitual, pero no hay una licencia que lo cubra. MusicBrainz pide además que contribuyan los proyectos comerciales.

### Otros catálogos

- **Deezer**: `SOTY_CATALOG=deezer`. Gratis y sin claves, pero no es abierto; mira sus [condiciones](https://developers.deezer.com/termsofuse).
- **Spotify**: pide una cuenta **Premium**, y una app nueva es de nivel *Personal*, hasta 5 usuarios. Para más hace falta el nivel *Business*, con empresa registrada. Si aun así lo quieres, crea una app en <https://developer.spotify.com/dashboard> con «Web API», copia el *Client ID* en `SPOTIFY_CLIENT_ID` y el *Client secret* en `docker/secrets/spotify_client_secret`, y repite `docker compose up -d --force-recreate app`. No se puede cobrar por funciones que dependan de Spotify ni usar «Wrapped» en el nombre.

Al cambiar de catálogo, los rankings guardados conservan títulos y textos, pero no las portadas del anterior.

## Subir a Instagram

Cada historia tiene un botón «Subir a story». Instagram solo deja que abra una historia ya montada una app instalada, no una web, así que hay dos caminos:

| Desde | Qué pasa al pulsarlo |
| --- | --- |
| La app de Android | Se abre Instagram con la imagen puesta en la historia |
| El navegador del móvil, Android o iPhone | Se abre el menú de compartir con la imagen: Instagram y, dentro, la historia |
| El ordenador | El botón no sale; se descarga la imagen |

La web también se instala desde el navegador («Añadir a pantalla de inicio»). Una app de iPhone que abra la historia directamente exigiría la cuenta de desarrollador de Apple, que es de pago.

### Crear la app de Android

Es la misma web en su propia ventana, más ese botón. Se crea en tu servidor, sin Android Studio y sin Play Store, y solo pide permiso de internet. Con `DOMAIN` puesto en `.env` y la web en marcha:

```sh
docker compose run --rm --build android
```

Desde ese momento se descarga en `https://tudominio.com/app`. Hace falta Android 10 o posterior y que la web tenga un certificado válido (el autofirmado no sirve). Como la app enseña tu web, los cambios de la web llegan solos: solo hay que repetir la orden si cambia el dominio o la carpeta `android/`.

La primera vez se genera la clave que firma la app. Guarda una copia fuera de la Raspberry, porque sin ella quien ya la tenga instalada no podrá actualizarla:

```sh
docker compose run --rm -T android tar -c -C /clave . > clave-android.tar
```

### Ir directo a la historia

Instagram pide que la app se identifique con un número de app de Meta. Es gratis:

1. Entra en <https://developers.facebook.com/apps> y crea una app.
2. Copia su identificador («App ID») en `INSTAGRAM_APP_ID`, en `.env`.
3. `docker compose up -d`. No hay que volver a crear la app de Android.

No es una clave: es público y no da acceso a nada. Sin él todo funciona igual, pero Instagram pregunta antes si la imagen va a una historia, a un mensaje o al perfil.

## Desarrollo sin Docker

Hace falta PHP 8.3 o superior, Composer y Node 22.

```sh
cp .env.example .env
composer install && npm install
php artisan key:generate
php artisan migrate
php artisan catalog:build      # crea el buscador
npm run build                  # o "npm run dev" en otra terminal
php artisan serve
```

Pruebas: `php artisan test`. Estilo: `vendor/bin/pint`.

## Seguridad

La explicación para el público está en `/seguridad`. El resumen técnico:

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

El objetivo es WCAG 2.2 AA. Todo se maneja con teclado, los cambios se anuncian a los lectores de pantalla, y cada historia se puede copiar como texto. La web se adapta a 320 px de ancho (zoom del 400 %), a los colores del sistema y a quien pide menos movimiento, menos transparencia o más contraste. Al tocar el diseño, recuerda que las herramientas automáticas no miden el contraste a través del vidrio.

## Dónde está cada cosa

- `app/Support/Period.php`: cuándo se puede editar cada ranking.
- `app/Http/Controllers/RankingController.php`: top 5, favorita e historias.
- `resources/js/type.js`: las letras que llenan portadas, carteles e historias, y los colores de cada canción.
- `resources/js/art.js`: carga las portadas y saca de ellas los colores del fondo.
- `resources/js/glass.js` y `lens.js`: el vidrio de las historias (WebGL) y el de la web (CSS, con refracción solo en Chromium).
- `resources/js/search.js` y `app/Support/Catalog/`: el buscador de canciones. `SongIndex.php` es el buscador propio y `MusicBrainz.php`, el catálogo abierto; `Deezer.php` y `Spotify.php` son las alternativas.
- `app/Support/RecoveryCode.php`: el código que sustituye al correo.
- `resources/js/maker.js`, `tiles.js` y `draft.js`: el recorrido sin cuenta, la rejilla de portadas y lo que se guarda en el navegador.
- `resources/js/cover.js` y `OwnCoverController.php`: las portadas que pone cada persona.
- `resources/js/stories.js`: el dibujo de las dos historias (1080 × 1920).
- `resources/js/phone.js` y `android/`: «Subir a story», desde el navegador y desde la app.

## Licencia

El código es libre, con licencia [MIT](LICENSE). El catálogo de canciones es CC0. El logo de Spotify es de Spotify.
