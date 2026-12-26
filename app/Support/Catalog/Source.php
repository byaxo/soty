<?php

namespace App\Support\Catalog;

use Illuminate\Http\Client\ConnectionException;

/** Un servicio de música del que salen las canciones y las portadas. */
interface Source
{
    public function name(): string;

    /**
     * @return list<array{title: mixed, artist: mixed, album: mixed, cover: mixed}>|null null si no responde
     *
     * @throws ConnectionException
     */
    public function tracks(string $query): ?array;

    /**
     * Éxitos para empezar, con la misma forma que tracks(). Vacío si el servicio no lo ofrece.
     *
     * @return list<array{title: mixed, artist: mixed, album: mixed, cover: mixed}>|null
     *
     * @throws ConnectionException
     */
    public function popular(): ?array;

    /** Si el identificador de portada tiene el formato de este servicio. */
    public function owns(string $cover): bool;

    /**
     * Dirección de la imagen, siempre en el servidor de imágenes de este servicio.
     *
     * @throws ConnectionException
     */
    public function imageUrl(string $cover, int $size): ?string;
}
