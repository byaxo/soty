<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * El código que devuelve el acceso a quien olvida su contraseña. Sustituye al correo: así no
 * hay que pedirlo, guardarlo ni enviarlo. De él solo se guarda una huella.
 */
class RecoveryCode
{
    /** Sin I, L, O ni U, que se confunden al copiarlos a mano. */
    private const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    /** Donde espera, en la sesión cifrada, hasta que la persona dice que lo ha guardado. */
    private const SESSION = 'recovery_code';

    /** Pone un código nuevo a la cuenta. El anterior deja de servir. */
    public static function renew(User $user): void
    {
        // 20 letras de 32 posibles: 100 bits.
        $code = implode('', array_map(fn () => self::ALPHABET[random_int(0, 31)], range(1, 20)));

        $user->forceFill(['recovery_code' => Hash::make($code)])->save();
        session()->put(self::SESSION, implode('-', str_split($code, 5)));
    }

    public static function pending(): ?string
    {
        return session(self::SESSION);
    }

    public static function dismiss(): void
    {
        session()->forget(self::SESSION);
    }

    /** Tarda lo mismo exista o no la cuenta. */
    public static function matches(?User $user, string $typed): bool
    {
        $code = strtr(preg_replace('/[^0-9A-Z]/', '', strtoupper($typed)), ['O' => '0', 'I' => '1', 'L' => '1']);

        if ($user?->recovery_code === null) {
            Hash::make($code);

            return false;
        }

        return Hash::check($code, $user->recovery_code);
    }
}
