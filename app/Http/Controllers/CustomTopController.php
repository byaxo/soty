<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateCustomTopRequest;
use App\Models\Ranking;
use App\Support\Catalog\Catalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Los tops a medida: cinco canciones con el título que se quiera. */
class CustomTopController extends Controller
{
    public function create(Request $request, Catalog $catalog): View|RedirectResponse
    {
        if ($this->freeNumber($request) === null) {
            return $this->full();
        }

        return view('social.custom', ['ranking' => null, 'rows' => Ranking::rowsFor($request, null), 'source' => $catalog->source()->name()]);
    }

    public function store(UpdateCustomTopRequest $request): RedirectResponse
    {
        $number = $this->freeNumber($request);

        if ($number === null) {
            return $this->full();
        }

        $ranking = $request->user()->customTops()->create(['year' => Ranking::CUSTOM, 'month' => $number, 'title' => $request->title()]);
        $ranking->replaceSongs($request->songs());

        return $this->saved($ranking);
    }

    public function edit(Request $request, Catalog $catalog, string $top): View
    {
        $ranking = $this->find($request, $top);

        return view('social.custom', ['ranking' => $ranking, 'rows' => Ranking::rowsFor($request, $ranking), 'source' => $catalog->source()->name()]);
    }

    public function update(UpdateCustomTopRequest $request, string $top): RedirectResponse
    {
        $ranking = $this->find($request, $top);
        $ranking->update(['title' => $request->title()]);
        $ranking->replaceSongs($request->songs());

        return $this->saved($ranking);
    }

    public function story(Request $request, string $top): View
    {
        $ranking = $this->find($request, $top);
        abort_unless($ranking->isComplete(), 404);

        return view('social.story', ['ranking' => $ranking]);
    }

    public function destroy(Request $request, string $top): RedirectResponse
    {
        $this->find($request, $top)->delete();

        return to_route('social.profile')->with('status', 'Top borrado.');
    }

    private function find(Request $request, string $top): Ranking
    {
        $ranking = $request->user()->topAt($top);
        abort_unless($ranking?->isCustom(), 404);

        return $ranking;
    }

    private function freeNumber(Request $request): ?int
    {
        $free = array_diff(range(1, Ranking::MAX_CUSTOM), $request->user()->customTops()->pluck('month')->all());

        return $free === [] ? null : min($free);
    }

    private function full(): RedirectResponse
    {
        return to_route('social.profile')->with('status', 'Ya tienes '.Ranking::MAX_CUSTOM.' tops a medida. Borra uno para crear otro.');
    }

    private function saved(Ranking $ranking): RedirectResponse
    {
        $missing = Ranking::SIZE - $ranking->songs->count();

        return $missing === 0
            ? to_route('social.profile')->with('status', "«{$ranking->title}» está en tu perfil.")
            : to_route('social.custom.edit', $ranking->key())->with('status', $missing === 1
                ? 'Guardado. Con 1 canción más saldrá en tu perfil.'
                : "Guardado. Con $missing canciones más saldrá en tu perfil.");
    }
}
