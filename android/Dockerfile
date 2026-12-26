# syntax=docker/dockerfile:1

# Crea la app de Android sin Android Studio ni Gradle, también en una Raspberry.
FROM debian:trixie-slim
RUN apt-get update \
    && apt-get install -y --no-install-recommends aapt apksigner ca-certificates curl default-jdk-headless unzip zipalign \
    && rm -rf /var/lib/apt/lists/*
# De Google, gratis: la descripción de Android 14 para compilar y el conversor a su formato (R8, de código abierto).
RUN curl -fsSLo /tmp/plataforma.zip https://dl.google.com/android/repository/platform-34-ext7_r03.zip \
    && curl -fsSLo /opt/r8.jar https://dl.google.com/dl/android/maven2/com/android/tools/r8/8.13.23/r8-8.13.23.jar \
    && echo "16fdb74c55e59ae3ef52def135aec713508467bd56d7dabcd8c9be31fa8b20f3  /tmp/plataforma.zip" | sha256sum -c \
    && echo "e3cdcb003d9beca956209ad6b9e9df31f26b732bfaed9c7c8674e903ca9f3b81  /opt/r8.jar" | sha256sum -c \
    && unzip -p /tmp/plataforma.zip android-34/android.jar > /opt/android.jar \
    && rm /tmp/plataforma.zip
ENV ANDROID_JAR=/opt/android.jar R8_JAR=/opt/r8.jar
COPY AndroidManifest.xml /android/
COPY res /android/res
COPY src /android/src
COPY --chmod=755 crear.sh /usr/local/bin/soty-android
RUN mkdir /clave /srv/apk && chown 1000:1000 /clave /srv/apk
USER 1000:1000
CMD ["soty-android"]
