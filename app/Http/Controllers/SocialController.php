<?php

namespace App\Http\Controllers;

use App\Models\Ranking;
use App\Models\User;
use App\Support\Catalog\Catalog;
use App\Support\Social\Standings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SocialController extends Controller
{
    private const PER_PAGE = 25;

    private const PODIUM = 3;

    /** Tus amigos y tú, por tops hechos, y las solicitudes. */
    public function friends(Request $request): View
    {
        $user = $request->user();
        $friends = $user->friendIds();
        $people = $friends->isEmpty() ? collect() : Standings::query()->whereIn('users.id', [...$friends, $user->id])->get()->toBase();

        return view('social.friends', [
            'requests' => $user->friendRequests()->with('user')->latest('id')->get(),
            'sent' => $user->sentRequests()->with('friend')->latest('id')->get(),
            ...$this->board($user, $people, $friends),
        ]);
    }

    public function world(Request $request): View
    {
        $user = $request->user();
        $page = Standings::world()->simplePaginate(self::PER_PAGE, pageName: 'pagina');
        $tops = Standings::countFor($user);

        return view('social.world', [
            'page' => $page,
            'tops' => $tops,
            'place' => Standings::placeOf($user, $tops),
            ...$this->board($user, collect($page->items()), $user->friendIds(), podium: $page->onFirstPage()),
        ]);
    }

    /** El perfil propio, como lo ve quien puede entrar, y con sus mandos. */
    public function mine(Request $request): View
    {
        return $this->profile($request->user(), $request->user());
    }

    public function show(Request $request, User $user): View
    {
        return $this->profile($user, $request->user());
    }

    public function edit(Request $request, Catalog $catalog): View
    {
        return view('social.edit', ['user' => $request->user(), 'source' => $catalog->source()->name()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:40'],
            'bio' => ['nullable', 'string', 'max:160'],
            'avatar' => ['nullable', 'string', Rule::exists('own_covers', 'id')->where('user_id', $user->id)],
            'anthem_title' => ['nullable', 'string', 'max:120'],
            'anthem_artist' => ['nullable', 'required_with:anthem_title', 'string', 'max:120'],
            // La portada de una foto propia no: su canción de perfil sale del catálogo.
            'anthem_cover' => ['nullable', 'string', 'regex:'.Catalog::COVER, 'not_regex:/^propia-/'],
            'visibility' => ['required', Rule::in(User::VISIBILITIES)],
        ], [
            'anthem_artist.required_with' => 'Elige la canción de la lista que sale al escribir.',
            'visibility.in' => 'Elige quién puede ver tu perfil.',
            'avatar.exists' => 'Esa foto ya no existe. Vuelve a ponerla.',
        ]);

        $user->update([
            'name' => $data['name'],
            // Los saltos de línea no caben en la cabecera del perfil.
            'bio' => filled($data['bio'] ?? null) ? preg_replace('/\s+/u', ' ', trim($data['bio'])) : null,
            'avatar' => $data['avatar'] ?? null,
            'anthem' => filled($data['anthem_title'] ?? null)
                ? ['title' => $data['anthem_title'], 'artist' => $data['anthem_artist'], 'cover' => $data['anthem_cover'] ?? null]
                : null,
            'visibility' => $data['visibility'],
            'ranked' => $request->boolean('ranked'),
            'shows_reviews' => $request->boolean('shows_reviews'),
        ]);

        return to_route('social.profile')->with('status', 'Perfil guardado.');
    }

    /** Salir en Mundo con un toque, desde la propia clasificación. */
    public function join(Request $request): RedirectResponse
    {
        $request->user()->update(['ranked' => true]);

        return to_route('social.world')->with('status', 'Ya sales en Mundo.');
    }

    /** Un top de otra persona, o propio, entero. */
    public function top(Request $request, User $user, string $top): View
    {
        abort_unless($user->isOpenTo($request->user()), 404);
        $ranking = $user->topAt($top);
        abort_unless($ranking?->isComplete(), 404);

        return view('social.top', [
            'user' => $user,
            'ranking' => $ranking,
            'mine' => $request->user()->is($user),
            'reviews' => $user->shows_reviews,
        ]);
    }

    public function pin(Request $request, string $top): RedirectResponse
    {
        $user = $request->user();
        $ranking = $user->topAt($top);
        abort_unless($ranking?->isComplete(), 404);

        if ($ranking->pinned_at === null && $user->allTops()->whereNotNull('pinned_at')->count() >= User::MAX_PINS) {
            return to_route('social.profile')->with('status', 'Ya tienes tres tops fijados. Suelta uno para fijar otro.');
        }

        $pinned = $ranking->pinned_at === null;
        $ranking->forceFill(['pinned_at' => $pinned ? now() : null])->save();

        return to_route('social.profile')->with('status', $pinned ? 'Top fijado arriba.' : 'Top soltado.');
    }

    private function profile(User $user, User $viewer): View
    {
        $mine = $viewer->is($user);
        $open = $user->isOpenTo($viewer);
        $count = Standings::countFor($user);
        $tops = $open
            ? $user->allTops()->with('songs')->orderByDesc('year')->orderByDesc('month')->get()->toBase()
            : collect();
        [$complete, $unfinished] = $tops->partition->isComplete();

        return view('social.profile', [
            'user' => $user,
            'mine' => $mine,
            'open' => $open,
            // A quien no quiere salir en Mundo no se le cuentan los tops, salvo que deje entrar.
            'count' => $open || $user->ranked ? $count : null,
            'place' => Standings::placeOf($user, $count),
            'friendship' => $mine ? null : $viewer->friendshipWith($user),
            'pinned' => $complete->whereNotNull('pinned_at')->sortBy('pinned_at')->values(),
            'custom' => $complete->filter->isCustom()->sortBy('month')->values(),
            'unfinished' => $mine ? $unfinished->filter->isCustom()->values() : collect(),
            'years' => $complete->reject->isCustom()->sortBy(fn (Ranking $ranking) => $ranking->period()->isMonthly())->groupBy('year')->sortKeysDesc(),
        ]);
    }

    /**
     * Lo que necesita una clasificación: quién sale, qué perfiles se abren, las pilas de los tres
     * primeros y el último top de cada uno de los demás.
     *
     * @param  Collection<int, User>  $people
     * @param  Collection<int, int>  $friends
     * @return array<string, mixed>
     */
    private function board(User $viewer, Collection $people, Collection $friends, bool $podium = true): array
    {
        $leaders = $podium ? $people->where('tops', '>', 0)->take(self::PODIUM) : collect();
        $visible = $people->filter(fn (User $person) => $person->isOpenTo($viewer, $friends));

        return [
            'leaders' => $leaders,
            'people' => $people,
            'open' => $visible->pluck('id')->flip(),
            'winners' => Standings::winners($visible->intersect($leaders)),
            'latest' => Standings::latest($visible),
        ];
    }
}
