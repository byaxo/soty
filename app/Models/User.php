<?php

namespace App\Models;

use App\Support\Period;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Collection;
use Laravel\Fortify\TwoFactorAuthenticatable;

#[Fillable(['name', 'username', 'password', 'timezone', 'bio', 'avatar', 'anthem', 'visibility', 'ranked', 'shows_reviews'])]
#[Hidden(['password', 'recovery_code', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, TwoFactorAuthenticatable;

    /** Quién puede entrar en su perfil. */
    public const VISIBILITIES = ['todos', 'amigos', 'nadie'];

    public const MAX_PINS = 3;

    /** Lo mismo que pone la base de datos, para una cuenta recién creada. */
    protected $attributes = ['bio' => null, 'avatar' => null, 'anthem' => null, 'visibility' => 'amigos', 'ranked' => true, 'shows_reviews' => false];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'terms_accepted_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'anthem' => 'array',
            'ranked' => 'boolean',
            'shows_reviews' => 'boolean',
        ];
    }

    /**
     * Los tops del calendario: de un año o de un mes.
     *
     * @return HasMany<Ranking, $this>
     */
    public function rankings(): HasMany
    {
        return $this->hasMany(Ranking::class)->where('year', '>', Ranking::CUSTOM);
    }

    /**
     * Los tops a medida, con el título que les ha puesto.
     *
     * @return HasMany<Ranking, $this>
     */
    public function customTops(): HasMany
    {
        return $this->hasMany(Ranking::class)->where('year', Ranking::CUSTOM)->orderBy('month');
    }

    /** @return HasMany<Ranking, $this> */
    public function allTops(): HasMany
    {
        return $this->hasMany(Ranking::class);
    }

    /** El top que corresponde a una dirección: «2026», «2026-12» o «lista-3». */
    public function topAt(string $key): ?Ranking
    {
        [$year, $month] = preg_match('/\Alista-(\d{1,2})\z/', $key, $parts)
            ? [Ranking::CUSTOM, (int) $parts[1]]
            : [Period::parse($key)?->year ?? -1, Period::parse($key)?->month ?? -1];

        return $this->allTops()->with('songs')->where('year', $year)->where('month', $month)->first();
    }

    /** @return HasMany<OwnCover, $this> */
    public function ownCovers(): HasMany
    {
        return $this->hasMany(OwnCover::class);
    }

    /** La hora que es ahora mismo para esta persona. */
    public function localNow(): CarbonImmutable
    {
        return CarbonImmutable::now($this->timezone);
    }

    // --- Social ------------------------------------------------------------

    /**
     * Las solicitudes que ha recibido y no ha contestado.
     *
     * @return HasMany<Friendship, $this>
     */
    public function friendRequests(): HasMany
    {
        return $this->hasMany(Friendship::class, 'friend_id')->whereNull('accepted_at');
    }

    /** @return HasMany<Friendship, $this> */
    public function sentRequests(): HasMany
    {
        return $this->hasMany(Friendship::class)->whereNull('accepted_at');
    }

    /** Lo que haya entre las dos personas, lo pidiera quien lo pidiera. */
    public function friendshipWith(User $other): ?Friendship
    {
        return $this->friendships()
            ->where(fn (Builder $query) => $query->where('user_id', $other->id)->orWhere('friend_id', $other->id))
            ->first();
    }

    /** @return Collection<int, int> */
    public function friendIds(): Collection
    {
        return $this->friendships()->whereNotNull('accepted_at')->get(['user_id', 'friend_id'])->toBase()
            ->map(fn (Friendship $friendship) => $friendship->user_id === $this->id ? $friendship->friend_id : $friendship->user_id);
    }

    /** @return Builder<Friendship> */
    private function friendships(): Builder
    {
        return Friendship::query()->where(fn (Builder $query) => $query->where('user_id', $this->id)->orWhere('friend_id', $this->id));
    }

    /**
     * Si esa persona puede entrar en este perfil. Al mirar muchos a la vez se le pasan sus
     * amistades, para no preguntarlas una a una.
     *
     * @param  ?Collection<int, int>  $friends
     */
    public function isOpenTo(User $viewer, ?Collection $friends = null): bool
    {
        return $viewer->is($this)
            || $this->visibility === 'todos'
            || ($this->visibility === 'amigos' && ($friends ?? $viewer->friendIds())->contains($this->id));
    }

    /** La canción del perfil, con la misma forma que las de un top. */
    public function anthemSong(): ?Song
    {
        return $this->anthem ? new Song($this->anthem) : null;
    }
}
