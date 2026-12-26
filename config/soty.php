<?php

return [

    // Zona horaria para quien no la haya indicado al registrarse.
    'timezone' => env('SOTY_TIMEZONE', 'Europe/Madrid'),

    // Últimos días del mes en los que se puede editar la canción del mes.
    'monthly_open_days' => 2,

    // Solo para pruebas: deja abierta siempre la edición del mes en curso.
    'monthly_always_open' => (bool) env('SOTY_MONTHLY_ALWAYS_OPEN', false),

    // Datos que aparecen en los textos legales. Rellénalos antes de publicar.
    'legal' => [
        'owner' => env('SOTY_LEGAL_OWNER') ?: '[nombre del titular]',
        'contact' => env('SOTY_LEGAL_CONTACT') ?: '[correo de contacto]',
        'updated_at' => '2026-12-26',
    ],

];
