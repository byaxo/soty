<?php

namespace App\Models;

use App\Support\Period;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable(['year', 'month', 'title', 'winner_position', 'dedication'])]
class Ranking extends Model
{
    public const SIZE = 5;

    /** El año de los tops a medida, que no son de ninguno. Su «month» es su número. */
    public const CUSTOM = 0;

    public const MAX_CUSTOM = 12;

    protected function casts(): array
    {
        return ['dedication' => 'encrypted', 'pinned_at' => 'datetime'];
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

    public function isCustom(): bool
    {
        return $this->year === self::CUSTOM;
    }

    /** Su sitio en la dirección: «2026», «2026-12» o «lista-3». */
    public function key(): string
    {
        return $this->isCustom() ? "lista-$this->month" : $this->period()->key();
    }

    /** «2026», «Diciembre de 2026» o el título que le han puesto. */
    public function label(): string
    {
        return $this->isCustom() ? $this->title : Str::ucfirst($this->period()->label());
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
                // A medias no se enseña, así que tampoco puede seguir fijado en el perfil.
                'pinned_at' => count($songs) === self::SIZE ? $current->pinned_at : null,
            ])->save();
        });

        $this->unsetRelation('songs');
    }

    /**
     * Las cinco filas del formulario: lo que se acaba de enviar si hubo errores, o lo guardado.
     *
     * @return list<array<string, string>>
     */
    public static function rowsFor(Request $request, ?self $ranking): array
    {
        $saved = $ranking?->songs->map(fn ($song) => [...$song->only('title', 'artist', 'cover', 'review'), 'was' => $song->position])->all() ?? [];
        $source = (array) $request->old('songs', $saved);

        return array_map(function (int $index) use ($source) {
            $row = (array) ($source[$index] ?? []);

            return collect(['title', 'artist', 'cover', 'review', 'was'])
                ->mapWithKeys(fn ($field) => [$field => is_scalar($row[$field] ?? null) ? (string) $row[$field] : ''])
                ->all();
        }, range(0, self::SIZE - 1));
    }
}
