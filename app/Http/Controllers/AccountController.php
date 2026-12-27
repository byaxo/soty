<?php

namespace App\Http\Controllers;

use App\Models\Friendship;
use App\Models\OwnCover;
use App\Models\Ranking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountController extends Controller
{
    public function show(Request $request): View
    {
        $active = now()->subMinutes(config('session.lifetime'))->getTimestamp();

        return view('account.show', [
            'user' => $request->user(),
            'sessions' => $this->sessions($request)->where('last_activity', '>=', $active)->count(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->user()->update($request->validate([
            'name' => ['required', 'string', 'max:40'],
            'timezone' => ['required', 'string', 'timezone'],
        ]));

        return back()->with('status', 'Datos guardados.');
    }

    public function twoFactor(Request $request): View
    {
        return view('account.two-factor', ['user' => $request->user()]);
    }

    public function logoutOthers(Request $request): RedirectResponse
    {
        $request->validateWithBag('sessions', ['password' => ['required', 'string', 'current_password']]);

        // Invalida también las cookies de "mantener la sesión" de otros dispositivos.
        Auth::logoutOtherDevices($request->string('password')->value());
        $this->sessions($request)->where('id', '!=', $request->session()->getId())->delete();

        return back()->with('status', 'Hemos cerrado las demás sesiones.');
    }

    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();

        $data = [
            'cuenta' => [
                'usuario' => $user->username,
                'nombre' => $user->name,
                'zona_horaria' => $user->timezone,
                'alta' => $user->created_at->toIso8601String(),
                'terminos_aceptados' => $user->terms_accepted_at->toIso8601String(),
                'segundo_paso_activo' => $user->hasEnabledTwoFactorAuthentication(),
            ],
            'sesiones' => $this->sessions($request)->get(['ip_address', 'user_agent', 'last_activity'])->map(fn ($session) => [
                'ip' => $session->ip_address,
                'navegador' => $session->user_agent,
                'ultima_actividad' => date(DATE_ATOM, $session->last_activity),
            ]),
            'perfil' => [
                'bio' => $user->bio,
                'foto' => $user->avatar,
                'cancion' => $user->anthem,
                'quien_lo_ve' => $user->visibility,
                'sale_en_mundo' => $user->ranked,
                'ensena_resenas' => $user->shows_reviews,
            ],
            'amistades' => Friendship::query()->with(['user', 'friend'])->where('user_id', $user->id)->orWhere('friend_id', $user->id)->get()->map(fn (Friendship $friendship) => [
                'usuario' => ($friendship->user_id === $user->id ? $friendship->friend : $friendship->user)->username,
                'pedida_por_ti' => $friendship->user_id === $user->id,
                'aceptada' => $friendship->accepted_at?->toIso8601String(),
            ]),
            'rankings' => $user->allTops()->with('songs')->orderBy('year')->orderBy('month')->get()->map(fn (Ranking $ranking) => [
                'periodo' => $ranking->key(),
                'titulo' => $ranking->title,
                'fijado' => $ranking->pinned_at !== null,
                'canciones' => $ranking->songs->map(fn ($song) => [
                    'posicion' => $song->position,
                    'titulo' => $song->title,
                    'artista' => $song->artist,
                    'portada' => $song->cover,
                    'enlace' => $song->spotifyUrl(),
                    'resena' => $song->review,
                ]),
                'favorita' => $ranking->winner_position,
                'dedicatoria' => $ranking->dedication,
            ]),
            'portadas_propias' => $user->ownCovers()->get()->mapWithKeys(fn (OwnCover $cover) => [$cover->id => 'data:image/jpeg;base64,'.$cover->image]),
        ];

        return response()->streamDownload(
            fn () => print json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'soty-mis-datos.json',
            ['Content-Type' => 'application/json'],
        );
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('deletion', ['password' => ['required', 'string', 'current_password']]);

        $user = $request->user();

        DB::transaction(function () use ($request, $user) {
            $this->sessions($request)->delete();
            $user->allTops()->delete();
            $user->ownCovers()->delete();
            $user->delete();
        });

        Auth::logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('home')->with('status', 'Tu cuenta y tus rankings se han borrado.');
    }

    private function sessions(Request $request)
    {
        return DB::table('sessions')->where('user_id', $request->user()->getKey());
    }
}
