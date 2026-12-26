<?php

namespace App\Models;

use App\Support\Period;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

#[Fillable(['year', 'month', 'winner_position', 'dedication'])]
class Ranking extends Model
{
    public const SIZE = 5;

    protected function casts(): array
    {
        return ['dedication' => 'encrypted'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Song, $this> */
    public function songs(): HasMany
    {
        return $this->hasMany(Song::class)->orderBy('position');
    }

    public function period(): Period
    {
        return new Period($this->year, $this->month);
    }

    public function isComplete(): bool
    {
        return $this->songs->count() === self::SIZE;
    }

    public function winner(): ?Song
    {
        return $this->songs->firstWhere('position', $this->winner_position);
    }

    /**
     * Sustituye las canciones. Cada una puede traer en "was" la posición que
     * ocupaba, para que la favorita se conserve al reordenar.
     *
     * @param  list<array{title: string, artist: string, cover?: ?string, review?: ?string, was?: int|string|null}>  $songs
     */
    public function replaceSongs(array $songs): void
    {
        DB::transaction(function () use ($songs) {
            $current = static::whereKey($this->getKey())->lockForUpdate()->firstOrFail();
            $winner = null;

            $this->songs()->delete();

            foreach ($songs as $index => $song) {
                $this->songs()->create([
                    'position' => $index + 1,
                    'title' => $song['title'],
                    'artist' => $song['artist'],
                    'cover' => $song['cover'] ?? null,
                    'review' => $song['review'] ?? null,
                ]);

                if ($current->winner_position !== null && (int) ($song['was'] ?? 0) === $current->winner_position) {
                    $winner = $index + 1;
                }
            }

            $this->forceFill([
                'winner_position' => $winner,
                'dedication' => $winner === null ? null : $current->dedication,
            ])->save();
        });

        $this->unsetRelation('songs');
    }
}
