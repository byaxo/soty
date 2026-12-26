<?php

namespace App\Models;

use App\Support\Catalog\Spotify;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['position', 'title', 'artist', 'cover', 'review'])]
class Song extends Model
{
    protected function casts(): array
    {
        return ['review' => 'encrypted'];
    }

    /**
     * Lo que necesita el navegador para pintar la canción.
     *
     * @return array{title: string, artist: string, cover: ?string}
     */
    public function card(): array
    {
        return $this->only('title', 'artist', 'cover');
    }

    public function spotifyUrl(): ?string
    {
        return Spotify::link($this->cover);
    }
}
