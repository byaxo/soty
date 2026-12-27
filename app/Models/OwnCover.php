<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Una imagen que ha puesto la persona: la portada de una canción o su foto. Va cifrada, en base64,
 * y la ve quien puede ver el sitio donde está puesta.
 */
#[Fillable(['image'])]
class OwnCover extends Model
{
    public const PREFIX = 'propia-';

    public $incrementing = false;

    protected $keyType = 'string';

    protected static function booted(): void
    {
        static::creating(fn (self $cover) => $cover->id = self::PREFIX.Str::lower((string) Str::ulid()));
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return ['image' => 'encrypted'];
    }
}
