<?php

namespace App\Http\Controllers;

use App\Models\OwnCover;
use App\Models\Song;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class OwnCoverController extends Controller
{
    private const MAX_BYTES = 200_000;

    private const MAX_SIDE = 1000;

    /** De sobra: cinco canciones al mes durante años. */
    private const MAX_PER_USER = 500;

    /** Recibe el JPEG tal cual en el cuerpo. El navegador ya lo ha recortado y comprimido. */
    public function store(Request $request): JsonResponse
    {
        $image = $request->getContent();
        $size = strlen($image) <= self::MAX_BYTES && str_starts_with($image, "\xFF\xD8\xFF") ? @getimagesizefromstring($image) : false;

        if (! $size || $size[2] !== IMAGETYPE_JPEG || max($size[0], $size[1]) > self::MAX_SIDE) {
            throw ValidationException::withMessages(['cover' => 'Esa imagen no vale como portada.']);
        }

        $covers = $request->user()->ownCovers();

        // Las que se subieron y no llegaron a guardarse con ninguna canción.
        (clone $covers)->where('created_at', '<', now()->subDay())->whereNotIn('id', $this->used($request->user()))
            ->when($request->user()->avatar, fn ($query, $avatar) => $query->where('id', '!=', $avatar))->delete();

        if ((clone $covers)->count() >= self::MAX_PER_USER) {
            throw ValidationException::withMessages(['cover' => 'Has llegado al máximo de portadas propias.']);
        }

        return response()->json(['cover' => $covers->create(['image' => base64_encode($image)])->id], 201);
    }

    /** La propia, la foto de alguien o la portada de un top que se puede ver. Cualquier otra no existe. */
    public function show(Request $request, string $cover): Response
    {
        $found = OwnCover::query()->with('user')->findOrFail($cover);
        abort_unless($this->canSee($request->user(), $found), 404);
        $image = base64_decode($found->image);

        return response($image, 200, ['Content-Type' => 'image/jpeg', 'Content-Length' => (string) strlen($image)]);
    }

    private function canSee(User $viewer, OwnCover $cover): bool
    {
        $owner = $cover->user;

        return $viewer->is($owner)
            || $owner->avatar === $cover->id
            || ($owner->isOpenTo($viewer) && $this->used($owner)->where('cover', $cover->id)->exists());
    }

    private function used(User $user)
    {
        return Song::query()->select('cover')->whereNotNull('cover')->whereIn('ranking_id', $user->allTops()->select('id'));
    }
}
