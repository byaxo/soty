<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\RegisterResponse as Contract;

/** Antes de llegar al panel se enseña, una sola vez, el código de recuperación. */
class RegisterResponse implements Contract
{
    public function toResponse($request)
    {
        return to_route('recovery.code');
    }
}
