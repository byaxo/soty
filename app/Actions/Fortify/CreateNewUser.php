<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Support\RecoveryCode;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /** @param  array<string, mixed>  $input */
    public function create(array $input): User
    {
        if (is_string($input['username'] ?? null)) {
            $input['username'] = Str::lower(trim($input['username']));
        }

        // La zona la rellena el navegador: si no es válida se usa la de por defecto.
        if (! in_array($input['timezone'] ?? null, timezone_identifiers_list(), true)) {
            $input['timezone'] = config('soty.timezone');
        }

        $data = Validator::make($input, [
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9._-]+$/D', Rule::unique(User::class)],
            'password' => $this->passwordRules(),
            'timezone' => ['required', 'string'],
            'terms' => ['accepted'],
        ])->validate();

        // El nombre es la firma de las historias. Empieza siendo el usuario y se cambia en la cuenta.
        $user = new User(['name' => $data['username'], ...Arr::except($data, 'terms')]);
        $user->terms_accepted_at = now();
        RecoveryCode::renew($user);

        return $user;
    }
}
