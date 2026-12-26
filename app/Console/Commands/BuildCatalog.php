<?php

namespace App\Console\Commands;

use App\Support\Catalog\SongIndex;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('catalog:build')]
#[Description('Crea el buscador a partir de database/catalog/songs.tsv.gz')]
class BuildCatalog extends Command
{
    public function handle(SongIndex $index): int
    {
        ini_set('memory_limit', '1G');
        $this->info(number_format($index->build(database_path('catalog/songs.tsv.gz')), 0, ',', '.').' canciones listas para buscar.');

        return self::SUCCESS;
    }
}
