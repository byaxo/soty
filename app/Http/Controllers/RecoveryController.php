<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\RecoveryCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RecoveryController extends Controller
{
    /** Entrada para quien ha olvidado la contraseña: usuario, código y contraseña nueva. */
    public function recover(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:30'],
            'recovery_code' => ['required', 'string', 'max:60'],
            'password' => ['required', 'string', 'max:128', Password::default(), 'confirmed'],
        ]);

        $user = User::firstWhere('username', Str::lower($data['username']));

        if (! RecoveryCode::matches($user, $data['recovery_code'])) {
            throw ValidationException::withMessages(['recovery_code' => 'El usuario o el código no coinciden.']);
        }

        DB::transaction(function () use ($user, $data) {
            $user->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
            DB::table('sessions')->where('user_id', $user->getKey())->delete();
            RecoveryCode::renew($user);
        });

        // No entra directamente: si tiene segundo paso, se le pide al entrar.
        return to_route('recovery.code')->with('status', 'Contraseña cambiada. Entra con la nueva.');
    }

    /** Enseña el código recién creado. Solo lo ve la sesión en la que se creó. */
    public function code(): View|RedirectResponse
    {
        $code = RecoveryCode::pending();

        return $code === null ? to_route('panel') : view('auth.recovery-code', ['code' => $code]);
    }

    public function saved(): RedirectResponse
    {
        RecoveryCode::dismiss();

        return to_route('panel');
    }

    public function renew(Request $request): RedirectResponse
    {
        RecoveryCode::renew($request->user());

        return to_route('recovery.code');
    }
}
