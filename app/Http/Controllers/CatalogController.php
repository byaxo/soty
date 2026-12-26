<?php

namespace App\Http\Controllers;

use App\Support\Catalog\Catalog;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CatalogController extends Controller
{
    public function search(Request $request, Catalog $catalog): JsonResponse
    {
        ['q' => $query] = $input = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:120'],
            'pagina' => ['nullable', 'integer', 'between:1,500'],
        ]);
        $page = (int) ($input['pagina'] ?? 0);
        $deep = $request->boolean('todo') && $catalog->source()->isOpen();

        return $this->songs($page ? $catalog->more($query, $page) : $catalog->search($query, $deep), fn () => ! $deep && $catalog->more($query, $page + 1) !== []);
    }

    public function popular(Catalog $catalog): JsonResponse
    {
        return $this->songs($catalog->popular());
    }

    /**
     * @param  list<array<string, ?string>>|null  $songs
     * @param  (Closure(): bool)|null  $more  si queda otra página
     */
    private function songs(?array $songs, ?Closure $more = null): JsonResponse
    {
        return $songs === null
            ? response()->json(['message' => 'El buscador no responde.'], 503)
            : response()->json(['songs' => $songs, ...$more ? ['more' => $more()] : []]);
    }

    public function cover(Catalog $catalog, string $cover, int $size): Response
    {
        $image = $catalog->coverImage($cover, $size);
        abort_if($image === null, 404);

        return response($image, 200, ['Content-Type' => 'image/jpeg', 'Content-Length' => (string) strlen($image)]);
    }
}
