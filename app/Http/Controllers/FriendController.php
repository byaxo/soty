<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FriendController extends Controller
{
    private const MAX_FRIENDS = 500;

    private const MAX_PENDING = 50;

    /** Pide amistad por el nombre de usuario. Si la otra persona ya la había pedido, quedan como amigos. */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->validate(['username' => ['required', 'string', 'max:31']]);
        $friend = User::firstWhere('username', Str::lower(ltrim(trim($request->string('username')->value()), '@')));

        $refuse = fn (string $message) => throw ValidationException::withMessages(['username' => $message]);

        match (true) {
            $friend === null => $refuse('No hay nadie con ese usuario. Pídele que lo mire en su perfil.'),
            $friend->is($user) => $refuse('Ese es tu propio usuario.'),
            default => null,
        };

        $current = $user->friendshipWith($friend);

        if ($current?->accepted_at) {
            return back()->with('status', "Ya sois amigos $friend->name y tú.");
        }

        if ($current?->friend_id === $user->id) {
            $current->update(['accepted_at' => now()]);

            return back()->with('status', "Ahora $friend->name y tú sois amigos.");
        }

        if ($current === null) {
            if ($user->sentRequests()->count() >= self::MAX_PENDING || $user->friendIds()->count() >= self::MAX_FRIENDS) {
                $refuse('Tienes demasiadas solicitudes sin contestar. Cancela alguna para enviar otra.');
            }

            $user->sentRequests()->createOrFirst(['friend_id' => $friend->id]);
        }

        return back()->with('status', "Solicitud enviada a $friend->name.");
    }

    public function accept(Request $request, User $user): RedirectResponse
    {
        $request->user()->friendRequests()->where('user_id', $user->id)->firstOrFail()->update(['accepted_at' => now()]);

        return back()->with('status', "Ahora $user->name y tú sois amigos.");
    }

    /** Rechaza, cancela o deja de ser amigo: en los tres casos desaparece lo que hubiera. */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $friendship = $request->user()->friendshipWith($user);
        $friendship?->delete();

        return back()->with('status', match (true) {
            (bool) $friendship?->accepted_at => "$user->name ya no está entre tus amigos.",
            $friendship?->user_id === $user->id => 'Solicitud rechazada.',
            default => 'Solicitud cancelada.',
        });
    }
}
