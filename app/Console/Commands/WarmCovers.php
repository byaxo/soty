<?php

namespace App\Console\Commands;

use App\Support\Catalog\Catalog;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('catalog:warm')]
#[Description('Descarga las portadas de los éxitos para que la primera visita no espere')]
class WarmCovers extends Command
{
    public function handle(Catalog $catalog): int
    {
        if ($catalog->source()->isOpen()) {
            foreach ($catalog->popular() ?? [] as $song) {
                foreach (Catalog::COVER_SIZES as $size) {
                    $catalog->coverImage($song['cover'], $size);
                }
            }
        }

        return self::SUCCESS;
    }
}
