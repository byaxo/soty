<?php

namespace App\Http\Requests;

use App\Models\OwnCover;
use App\Models\Ranking;
use App\Support\Catalog\Catalog;
use Closure;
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
            'songs.*.cover' => ['nullable', 'string', 'regex:'.Catalog::COVER, $this->ownCoverExists(...)],
            'songs.*.review' => ['nullable', 'string', 'max:500'],
            'songs.*.was' => ['nullable', 'integer', 'between:1,'.Ranking::SIZE],
        ];
    }

    /** Una portada propia solo vale si es de quien guarda. */
    private function ownCoverExists(string $attribute, mixed $cover, Closure $fail): void
    {
        if (is_string($cover) && str_starts_with($cover, OwnCover::PREFIX) && ! $this->user()->ownCovers()->whereKey($cover)->exists()) {
            $fail('Esa portada ya no existe. Vuelve a ponerla.');
        }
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
