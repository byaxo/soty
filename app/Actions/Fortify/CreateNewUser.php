<?php

namespace App\Actions\Fortify;

use App\Models\User;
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
        if (is_string($input['email'] ?? null)) {
            $input['email'] = Str::lower($input['email']);
        }

        // La zona la rellena el navegador: si no es válida se usa la de por defecto.
        if (! in_array($input['timezone'] ?? null, timezone_identifiers_list(), true)) {
            $input['timezone'] = config('soty.timezone');
        }

        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:40'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => $this->passwordRules(),
            'timezone' => ['required', 'string'],
            'terms' => ['accepted'],
        ])->validate();

        $user = new User(Arr::except($data, 'terms'));
        $user->terms_accepted_at = now();
        $user->save();

        return $user;
    }
}
