<?php

namespace App\Http\Requests;

use App\Models\Ranking;
use App\Support\Catalog\Catalog;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSongsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'songs' => ['required', 'array', 'max:'.Ranking::SIZE],
            'songs.*' => ['array:title,artist,cover,review,was'],
            'songs.*.title' => ['nullable', 'required_with:songs.*.artist,songs.*.review', 'string', 'max:120'],
            'songs.*.artist' => ['nullable', 'required_with:songs.*.title,songs.*.review', 'string', 'max:120'],
            'songs.*.cover' => ['nullable', 'string', 'regex:'.Catalog::COVER],
            'songs.*.review' => ['nullable', 'string', 'max:500'],
            'songs.*.was' => ['nullable', 'integer', 'between:1,'.Ranking::SIZE],
        ];
    }

    /**
     * Las filas rellenas, en orden. Las vacías se ignoran para poder guardar a medias.
     *
     * @return list<array<string, mixed>>
     */
    public function songs(): array
    {
        return array_values(array_filter($this->validated('songs'), fn (array $song) => filled($song['title'] ?? null)));
    }
}
