<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSongsRequest;
use App\Models\Ranking;
use App\Support\Catalog\Catalog;
use App\Support\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RankingController extends Controller
{
    public function index(Request $request): View
    {
        $now = $request->user()->localNow();
        $current = [Period::yearOf($now), Period::monthOf($now)];

        $rankings = $request->user()->rankings()->with('songs')
            ->orderByDesc('year')->orderByDesc('month')->get()->toBase()
            ->keyBy(fn (Ranking $ranking) => $ranking->period()->key());

        return view('panel.index', [
            'now' => $now,
            'current' => array_map(fn (Period $period) => [$period, $rankings->get($period->key())], $current),
            // Por años, del más reciente al más antiguo. En cada uno, primero el del año y luego sus meses.
            'archive' => $rankings->except(array_map(fn (Period $period) => $period->key(), $current))
                ->sortBy(fn (Ranking $ranking) => $ranking->period()->isMonthly())
                ->groupBy('year')->sortKeysDesc(),
        ]);
    }

    /** Un año entero: sus doce meses y, con diciembre, el top del año. */
    public function calendar(Request $request, ?string $year = null): View
    {
        $now = $request->user()->localNow();
        $years = Period::years($now);
        $year = (int) ($year ?? $now->year);
        abort_unless(in_array($year, $years, true), 404);

        $rankings = $request->user()->rankings()->with('songs')->where('year', $year)->get()->keyBy('month');

        return view('panel.calendar', [
            'now' => $now,
            'year' => $year,
            'years' => $years,
            'annual' => [new Period($year), $rankings->get(0)],
            'months' => array_map(fn (int $month) => [new Period($year, $month), $rankings->get($month)], range(1, 12)),
            'done' => $rankings->filter(fn (Ranking $ranking) => $ranking->month > 0 && $ranking->isComplete())->count(),
        ]);
    }

    public function edit(Request $request, Catalog $catalog, Period $period): View
    {
        $ranking = $this->find($request, $period);

        if (! $period->isOpen($request->user()->localNow())) {
            return view('panel.closed', ['period' => $period]);
        }

        return view('panel.songs', [
            'period' => $period,
            'ranking' => $ranking,
            'rows' => $this->rows($request, $ranking),
            'source' => $catalog->source()->name(),
        ]);
    }

    public function update(UpdateSongsRequest $request, Period $period): RedirectResponse
    {
        $this->find($request, $period);
        $this->ensureOpen($request, $period);

        $ranking = $request->user()->rankings()->createOrFirst(['year' => $period->year, 'month' => $period->month]);
        $ranking->replaceSongs($request->songs());

        if ($ranking->isComplete()) {
            return to_route('rankings.winner', $period->key())->with('status', 'Top 5 guardado.');
        }

        $missing = Ranking::SIZE - $ranking->songs->count();

        return to_route('rankings.edit', $period->key())->with('status', $missing === 1
            ? 'Guardado. Te falta 1 canción para completar el top 5.'
            : "Guardado. Te faltan $missing canciones para completar el top 5.");
    }

    public function winner(Request $request, Period $period): View|RedirectResponse
    {
        $ranking = $this->find($request, $period);

        if (! $ranking?->isComplete() || ! $period->isOpen($request->user()->localNow())) {
            return to_route('rankings.edit', $period->key());
        }

        return view('panel.winner', ['period' => $period, 'ranking' => $ranking]);
    }

    public function updateWinner(Request $request, Period $period): RedirectResponse
    {
        $ranking = $this->find($request, $period);
        $this->ensureOpen($request, $period);
        abort_unless($ranking?->isComplete(), 404);

        $ranking->update($request->validate([
            'winner_position' => ['required', 'integer', Rule::in($ranking->songs->pluck('position'))],
            'dedication' => ['nullable', 'string', 'max:140'],
        ]));

        return to_route('rankings.stories', $period->key())->with('status', 'Tu '.$period->winnerName().' está guardada.');
    }

    public function stories(Request $request, Period $period): View|RedirectResponse
    {
        $ranking = $this->find($request, $period);

        if (! $ranking?->isComplete()) {
            return to_route('rankings.edit', $period->key());
        }

        return view('panel.stories', ['period' => $period, 'ranking' => $ranking]);
    }

    /**
     * Siempre a través de la persona autenticada: nadie puede pedir el ranking de otra.
     * Un periodo sin ranking solo existe si está en el calendario.
     */
    private function find(Request $request, Period $period): ?Ranking
    {
        $ranking = $request->user()->rankings()->with('songs')
            ->where('year', $period->year)->where('month', $period->month)->first();

        abort_unless($ranking || $period->isListed($request->user()->localNow()), 404);

        return $ranking;
    }

    private function ensureOpen(Request $request, Period $period): void
    {
        abort_unless($period->isOpen($request->user()->localNow()), 403, 'Este top 5 todavía no se ha abierto.');
    }

    /**
     * Las cinco filas del formulario: lo que se acaba de enviar si hubo errores, o lo guardado.
     *
     * @return list<array<string, string>>
     */
    private function rows(Request $request, ?Ranking $ranking): array
    {
        $saved = $ranking?->songs->map(fn ($song) => [...$song->only('title', 'artist', 'cover', 'review'), 'was' => $song->position])->all() ?? [];
        $source = (array) $request->old('songs', $saved);

        return array_map(function (int $index) use ($source) {
            $row = (array) ($source[$index] ?? []);

            return collect(['title', 'artist', 'cover', 'review', 'was'])
                ->mapWithKeys(fn ($field) => [$field => is_scalar($row[$field] ?? null) ? (string) $row[$field] : ''])
                ->all();
        }, range(0, Ranking::SIZE - 1));
    }
}
