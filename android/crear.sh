#!/bin/sh
# Crea la app de Android para tu dominio:  COMPOSE_PROFILES=android en .env
set -eu

case "${DOMAIN:-localhost}" in
    localhost|*[!a-zA-Z0-9.-]*) echo "Pon antes en .env el dominio de tu web: DOMAIN=tudominio.com" >&2; exit 1;;
esac

# La clave que firma la app. Android solo acepta una actualización si lleva la misma.
if [ ! -e /clave/soty.p12 ]; then
    umask 077
    head -c 32 /dev/urandom | base64 | tr -d '\n' > /clave/contrasena
    keytool -genkeypair -keystore /clave/soty.p12 -storetype PKCS12 -storepass:file /clave/contrasena \
        -alias soty -keyalg RSA -keysize 4096 -validity 18250 -dname "CN=$DOMAIN"
    umask 022
fi

work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
cp -r /android/. "$work"
cd "$work"
printf '<?xml version="1.0" encoding="utf-8"?>\n<resources><string name="site">https://%s</string></resources>\n' "$DOMAIN" > res/values/site.xml

mkdir -p gen classes
# La versión son los minutos desde 1970: cada vez que se crea, es una actualización de la anterior.
aapt package -f -M AndroidManifest.xml -S res -I "$ANDROID_JAR" -J gen -F soty.apk \
    --version-code "$(($(date +%s) / 60))" --version-name "$(date +%Y.%m.%d)"
javac --release 17 -Xlint:-options -cp "$ANDROID_JAR" -d classes $(find src gen -name '*.java')
java -cp "$R8_JAR" com.android.tools.r8.D8 --release --min-api 29 --lib "$ANDROID_JAR" --output . $(find classes -name '*.class')
aapt add soty.apk classes.dex > /dev/null
zipalign -f 4 soty.apk alineada.apk
apksigner sign --ks /clave/soty.p12 --ks-pass file:/clave/contrasena --out firmada.apk alineada.apk
apksigner verify firmada.apk

cp firmada.apk /srv/apk/soty.apk.nueva
mv /srv/apk/soty.apk.nueva /srv/apk/soty.apk
echo "Lista. Descárgala desde el móvil en https://$DOMAIN/app"
