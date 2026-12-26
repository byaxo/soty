# soty

*Song of the year.* Haz el top 5 de tus canciones del año, escribe una reseña de cada una, elige la favorita, dedícale una frase y crea dos historias de Instagram. No hace falta cuenta: en `/crear` cualquiera lo hace en su navegador. Con cuenta se guarda y, los dos últimos días de cada mes, se abre además un top 5 mensual: la *sotm*.

Laravel 13, Blade y JavaScript sin framework. PostgreSQL, PHP-FPM y Caddy en Docker.

## Arrancar con Docker

```sh
./docker/setup.sh              # genera las claves y un .env (solo la primera vez)
docker compose up -d --build
```

Abre <https://localhost>. El certificado local es autofirmado, así que el navegador avisará la primera vez.

Para probar el ranking mensual cualquier día, pon `SOTY_MONTHLY_ALWAYS_OPEN=true` en `.env` y repite `docker compose up -d`.

### Conectar Spotify

Sin claves, el buscador usa Deezer. Para usar el catálogo y las portadas de Spotify:

1. Entra en <https://developer.spotify.com/dashboard> con una cuenta **Premium** y crea una app. Marca «Web API»; como «Redirect URI» vale `https://localhost`, porque no se usa.
2. Copia el *Client ID* en `SPOTIFY_CLIENT_ID`, dentro de `.env`.
3. Ejecuta `./docker/setup.sh` si no existe `docker/secrets/spotify_client_secret`, y pega dentro el *Client secret*.
4. Repite `docker compose up -d --force-recreate app`.

Nadie tiene que vincular su cuenta de Spotify para buscar. Si algo falla, el motivo sale en `docker compose logs app`.

Lo que piden sus [condiciones](https://developer.spotify.com/terms), su [política](https://developer.spotify.com/policy) y su [guía de diseño](https://developer.spotify.com/documentation/design), y ya está hecho: las portadas se ven enteras, sin nada encima, con el logo de Spotify y un enlace a cada canción; no se guardan imágenes; y su catálogo no se mezcla con el de Deezer. Lo que queda de tu parte:

- Una app nueva está en el nivel *Personal*, pensado para pruebas (hasta 5 usuarios). Para abrir la web al público hay que pedir el nivel *Business*, que exige una empresa registrada y su aprobación.
- No se puede cobrar por funciones que dependan de Spotify, ni usar «Wrapped» en el nombre.
- Una imagen no puede llevar un enlace. Al publicar la historia, añade el *sticker* de enlace a la canción.

### Publicarlo en Render

[![Deploy to Render](https://render.com/images/deploy-to-render-button.svg)](https://render.com/deploy?repo=https://github.com/byaxo/soty)

`render.yaml` crea la web y su base de datos en Fráncfort, con HTTPS. El repositorio es privado, así que Render te pedirá permiso para leerlo. Pregunta también el titular y el contacto que salen en los términos.

El plan gratuito sirve para probar, no para quedarse:

- La web se duerme tras 15 minutos sin visitas y tarda cerca de un minuto en despertar.
- **La base de datos gratuita caduca a los 30 días** y, con ella, las cuentas y la propia web. Antes, cambia el plan de `soty-db` a uno de pago.
- No puede enviar correo por SMTP: sin el plan de pago nadie puede recuperar su contraseña.

Copia `APP_KEY` desde el panel de Render a un lugar seguro. Si usas tu propio dominio, añade `APP_URL=https://tudominio.com`.

### Publicarlo en un servidor propio

1. Apunta el dominio al servidor y abre los puertos 80 y 443.
2. En `.env`: `DOMAIN=tudominio.com` y `BIND=0.0.0.0`. Caddy obtiene y renueva el certificado solo.
3. Configura el correo (`MAIL_*` en `.env` y la contraseña en `docker/secrets/mail_password`). Sin él, nadie puede recuperar su contraseña.
4. Rellena `SOTY_LEGAL_OWNER` y `SOTY_LEGAL_CONTACT`, y pide a un profesional que revise los términos. El texto incluido es un punto de partida.
5. Revisa las condiciones de Spotify (arriba) o de la [API de Deezer](https://developers.deezer.com/termsofuse) para tu caso, sobre todo si la web va a dar ingresos. Las portadas pertenecen a sus titulares.
6. Guarda copia de `docker/secrets/app_key` **fuera del servidor**. Sin esa clave no se pueden leer las reseñas, las dedicatorias ni los segundos pasos.

Copia de seguridad de la base de datos:

```sh
docker compose exec -T db sh -c 'PGPASSWORD=$(cat /run/secrets/db_password) pg_dump -U soty soty' > copia.sql
```

Si pones un proxy o una CDN delante, configura `trusted_proxies` en Caddy: si no, todas las visitas compartirán IP y también los límites de intentos.

## Desarrollo sin Docker

Hace falta PHP 8.3 o superior, Composer y Node 22.

```sh
cp .env.example .env
composer install && npm install
php artisan key:generate
php artisan migrate
npm run build                  # o "npm run dev" en otra terminal
php artisan serve
```

Pruebas: `php artisan test`. Estilo: `vendor/bin/pint`.

## Seguridad

La explicación para el público está en `/seguridad`. El resumen técnico:

| Capa | Qué hay |
| --- | --- |
| Contraseñas | Argon2id (64 MiB, 4 pasadas), 12 caracteres como mínimo y comprobación contra filtraciones con k-anonimato |
| Acceso | Laravel Fortify, segundo paso TOTP opcional, 5 intentos por minuto por correo e IP y 20 por IP |
| Sesiones | En base de datos y cifradas; cookie `__Host-` con `Secure`, `HttpOnly` y `SameSite=Lax`; cambiar la contraseña cierra las demás |
| Datos | Reseñas y dedicatorias cifradas con AES-256; cada consulta parte de la persona autenticada |
| Navegador | CSP sin `unsafe-inline` ni terceros, `frame-ancestors 'none'`, HSTS, `nosniff` |
| Buscador | El servidor consulta Spotify o Deezer; solo acepta identificadores validados, comprueba que cada portada sea un JPEG y no la guarda |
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
- `resources/js/search.js` y `app/Support/Catalog/`: el buscador de canciones. `Spotify.php` y `Deezer.php` son los dos catálogos posibles.
- `resources/js/maker.js`, `tiles.js` y `draft.js`: el recorrido sin cuenta, la rejilla de portadas y lo que se guarda en el navegador.
- `resources/js/stories.js`: el dibujo de las dos historias (1080 × 1920).
