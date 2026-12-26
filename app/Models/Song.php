<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['position', 'title', 'artist', 'review'])]
class Song extends Model
{
    protected function casts(): array
    {
        return ['review' => 'encrypted'];
    }
}
