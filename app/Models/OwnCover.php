<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Una portada que ha puesto la persona. Va cifrada, en base64, y solo la ve su dueño. */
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

    protected function casts(): array
    {
        return ['image' => 'encrypted'];
    }
}
