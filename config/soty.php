<?php

return [

    // Zona horaria para quien no la haya indicado al registrarse.
    'timezone' => env('SOTY_TIMEZONE', 'Europe/Madrid'),

    // Últimos días del mes en los que se puede editar la canción del mes.
    'monthly_open_days' => 2,

    // Solo para pruebas: deja abierta siempre la edición del mes en curso.
    'monthly_always_open' => (bool) env('SOTY_MONTHLY_ALWAYS_OPEN', false),

    // De dónde salen canciones y portadas: "abierto" (MusicBrainz) o "deezer". Con claves de Spotify manda Spotify.
    'catalog' => env('SOTY_CATALOG', 'abierto'),

    // Cómo se presenta soty a MusicBrainz. Agradecen un contacto: "soty/1.0 ( https://tudominio.com )".
    'agent' => env('SOTY_AGENT') ?: 'soty/1.0',

    // El buscador que crea «php artisan catalog:build», el de «catalog:full» con todo lo demás, y dónde se guardan las portadas del catálogo abierto.
    'index' => database_path('catalog/songs.sqlite'),
    'full' => (env('SOTY_SONGS') ?: storage_path('app/songs')).'/todas.sqlite',
    'covers' => env('SOTY_COVERS') ?: storage_path('app/covers'),

    // Número de app de Meta: con él, la app de Android abre Instagram directamente en la historia. Es público.
    'instagram' => env('INSTAGRAM_APP_ID'),

    // La app de Android que crea el servicio «android» de compose.yaml.
    'apk' => env('SOTY_APK') ?: storage_path('app/soty.apk'),

    // Datos que aparecen en los textos legales. Rellénalos antes de publicar.
    'legal' => [
        'owner' => env('SOTY_LEGAL_OWNER') ?: '[nombre del titular]',
        'contact' => env('SOTY_LEGAL_CONTACT') ?: '[contacto]',
        'updated_at' => '2026-12-26',
    ],

];
