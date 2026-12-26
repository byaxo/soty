<?php

namespace App\Http\Controllers;

use App\Support\Catalog\Catalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CatalogController extends Controller
{
    public function search(Request $request, Catalog $catalog): JsonResponse
    {
        $query = $request->validate(['q' => ['required', 'string', 'min:2', 'max:120']])['q'];
        $songs = $catalog->search($query);

        return $songs === null
            ? response()->json(['message' => 'El buscador no responde.'], 503)
            : response()->json(['songs' => $songs]);
    }

    public function cover(Catalog $catalog, string $cover, int $size): Response
    {
        $image = $catalog->coverImage($cover, $size);
        abort_if($image === null, 404);

        return response($image, 200, ['Content-Type' => 'image/jpeg', 'Content-Length' => (string) strlen($image)]);
    }
}
