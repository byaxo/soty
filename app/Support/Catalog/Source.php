<?php

namespace App\Support\Catalog;

use Illuminate\Http\Client\ConnectionException;

/** Un servicio de música del que salen las canciones y las portadas. */
interface Source
{
    public function name(): string;

    /** Su página, para enlazarla en los textos legales. */
    public function url(): string;

    /**
     * Si es un catálogo abierto que se busca en este servidor. Entonces no hace falta recordar
     * las búsquedas, y las portadas se guardan para no pedirlas cada vez.
     */
    public function isOpen(): bool;

    /**
     * @param  bool  $deep  buscar en todo el catálogo, aunque tarde más. Solo en los abiertos
     * @return list<array{title: mixed, artist: mixed, album: mixed, cover: mixed}>|null null si no responde
     *
     * @throws ConnectionException
     */
    public function tracks(string $query, bool $deep = false): ?array;

    /**
     * Solo las del catálogo propio, sin salir de este servidor. Vacío si no tiene.
     *
     * @return list<array{title: mixed, artist: mixed, album: mixed, cover: mixed}>
     */
    public function local(string $query, int $limit, int $from = 0): array;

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

    /** Si ese servidor es de los que reparten sus imágenes. No se visita ningún otro. */
    public function serves(string $host): bool;

    /**
     * Dirección de la imagen, siempre en un servidor de los que acepta serves().
     *
     * @throws ConnectionException
     */
    public function imageUrl(string $cover, int $size): ?string;
}
