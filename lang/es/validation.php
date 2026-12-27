<?php

return [
    'accepted' => 'Tienes que aceptar los términos para crear la cuenta.',
    'array' => 'El formato de :attribute no es válido.',
    'between' => ['numeric' => 'El valor de :attribute no es válido.'],
    'confirmed' => 'Las dos contraseñas no coinciden.',
    'current_password' => 'La contraseña no es correcta.',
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
    'unique' => 'Ese usuario ya está cogido. Prueba con otro.',

    'custom' => [
        'username' => ['regex' => 'Usa solo letras sin tilde, números, puntos y guiones.'],
        'winner_position' => ['required' => 'Elige una de tus cinco canciones.'],
    ],

    'attributes' => [
        'name' => 'tu nombre',
        'username' => 'tu usuario',
        'password' => 'la contraseña',
        'recovery_code' => 'el código de recuperación',
        'current_password' => 'tu contraseña actual',
        'timezone' => 'tu zona horaria',
        'dedication' => 'la dedicatoria',
        'title' => 'el título',
        'bio' => 'tu descripción',
        'songs' => 'las canciones',
        'songs.*.title' => 'el título',
        'songs.*.artist' => 'el artista',
        'songs.*.review' => 'la reseña',
    ],
];
