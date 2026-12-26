<?php

return [
    'accepted' => 'Tienes que aceptar los términos para crear la cuenta.',
    'array' => 'El formato de :attribute no es válido.',
    'between' => ['numeric' => 'El valor de :attribute no es válido.'],
    'confirmed' => 'Las dos contraseñas no coinciden.',
    'current_password' => 'La contraseña no es correcta.',
    'email' => 'Escribe un correo válido.',
    'in' => 'Elige una de tus cinco canciones.',
    'integer' => 'El valor de :attribute no es válido.',
    'max' => [
        'array' => 'Solo caben :max canciones.',
        'string' => 'Usa como máximo :max caracteres en :attribute.',
    ],
    'min' => ['string' => 'Usa al menos :min caracteres en :attribute.'],
    'password' => [
        'uncompromised' => 'Esa contraseña aparece en filtraciones conocidas de otras webs. Elige otra.',
    ],
    'required' => 'Falta :attribute.',
    'required_with' => 'Falta :attribute.',
    'string' => 'El formato de :attribute no es válido.',
    'timezone' => 'Elige una zona horaria de la lista.',
    'unique' => 'Ya hay una cuenta con ese correo.',

    'custom' => [
        'winner_position' => ['required' => 'Elige una de tus cinco canciones.'],
    ],

    'attributes' => [
        'name' => 'tu nombre',
        'email' => 'tu correo',
        'password' => 'la contraseña',
        'current_password' => 'tu contraseña actual',
        'timezone' => 'tu zona horaria',
        'dedication' => 'la dedicatoria',
        'songs' => 'las canciones',
        'songs.*.title' => 'el título',
        'songs.*.artist' => 'el artista',
        'songs.*.review' => 'la reseña',
    ],
];
