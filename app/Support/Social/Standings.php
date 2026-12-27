<?php

namespace App\Support\Social;

use App\Models\Ranking;
use App\Models\Song;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as Query;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * La clasificación por tops hechos. Cuentan los completos del calendario, así que hay como mucho trece
 * por año y nadie puede inflarla con tops a medida.
 */
class Standings
{
    /**
     * Cada persona con sus tops en «tops» y su puesto en «place». Quien empata comparte puesto.
     *
     * @return Builder<User>
     */
    public static function query(): Builder
    {
        return User::query()
            ->leftJoinSub(self::counts(), 'counts', 'counts.user_id', '=', 'users.id')
            ->select('users.*')
            ->selectRaw('coalesce(counts.tops, 0) as tops')
            ->selectRaw('rank() over (order by coalesce(counts.tops, 0) desc) as place')
            ->orderByDesc('tops')->orderBy('users.id');
    }

    /** Mundo: quien ha aceptado salir y tiene al menos un top. */
    public static function world(): Builder
    {
        return self::query()->where('users.ranked', true)->where('counts.tops', '>', 0);
    }

    public static function countFor(User $user): int
    {
        return self::complete()->where('rankings.user_id', $user->id)->count();
    }

    /** Su puesto en Mundo, o null si no sale. */
    public static function placeOf(User $user, int $tops): ?int
    {
        return ! $user->ranked || $tops === 0 ? null
            : 1 + self::world()->where('counts.tops', '>', $tops)->reorder()->count();
    }

    /**
     * Las canciones que ganaron en cada uno de sus tops, del más antiguo al más reciente. Si nadie ha
     * elegido favorita, la número 1.
     *
     * @param  Collection<int, User>  $users
     * @return Collection<int, Collection<int, Song>> por persona
     */
    public static function winners(Collection $users): Collection
    {
        return Ranking::query()->with('songs')->whereIn('user_id', $users->pluck('id'))
            ->where('year', '>', Ranking::CUSTOM)->orderBy('year')->orderBy('month')->get()->toBase()
            ->filter->isComplete()->groupBy('user_id')
            ->map(fn (Collection $rankings) => $rankings->map(fn (Ranking $ranking) => $ranking->winner() ?? $ranking->songs->first())->values());
    }

    /**
     * El último top completo de cada persona.
     *
     * @param  Collection<int, User>  $users
     * @return Collection<int, Ranking> por persona
     */
    public static function latest(Collection $users): Collection
    {
        $ids = self::complete()->whereIn('rankings.user_id', $users->pluck('id'))
            ->groupBy('rankings.user_id')->selectRaw('max(rankings.id) as id')->pluck('id');

        return Ranking::query()->with('songs')->findMany($ids)->toBase()->keyBy('user_id');
    }

    private static function counts(): Query
    {
        return self::complete()->groupBy('rankings.user_id')->select('rankings.user_id')->selectRaw('count(*) as tops');
    }

    /** Un top está completo cuando tiene la canción del puesto 5. */
    private static function complete(): Query
    {
        return DB::table('rankings')->where('rankings.year', '>', Ranking::CUSTOM)
            ->join('songs', fn ($join) => $join->on('songs.ranking_id', '=', 'rankings.id')->where('songs.position', '=', Ranking::SIZE));
    }
}
