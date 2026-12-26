<?php

namespace App\Console\Commands;

use App\Support\Catalog\FullIndex;
use App\Support\Catalog\SongIndex;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * Trae todas las canciones de MusicBrainz a este servidor. Se puede cortar y repetir: la
 * descarga sigue por donde iba. Mientras tanto la web funciona con lo que ya tenía.
 */
#[Signature('catalog:full {--file= : Usa un volcado ya descargado, y no lo borra}')]
#[Description('Importa los 32 millones de canciones de MusicBrainz. Descarga unos 2,5 GB')]
class ImportEverything extends Command
{
    private const DUMPS = 'https://data.metabrainz.org/pub/musicbrainz/canonical_data/';

    /** Lo que ocupan a la vez la descarga y el buscador nuevo, con margen. */
    private const NEEDED = 9_000_000_000;

    public function handle(FullIndex $index, SongIndex $home): int
    {
        ini_set('memory_limit', '1G');
        $folder = dirname(config('soty.full'));
        File::ensureDirectoryExists($folder);
        // Dos a la vez se pisarían el fichero.
        $lock = fopen("$folder/.lock", 'c');

        if (! flock($lock, LOCK_EX | LOCK_NB)) {
            $this->error('Ya hay una importación en marcha.');

            return self::FAILURE;
        }

        try {
            $dump = $this->option('file') ?: $this->download($folder);
            $count = $this->build($index, $home, $dump);
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }

        if (! $this->option('file')) {
            File::delete($dump);
        }
        $this->info(sprintf('%s canciones más, en %s GB.', $this->number($count), number_format(filesize(config('soty.full')) / 1e9, 1, ',')));

        return self::SUCCESS;
    }

    private function download(string $folder): string
    {
        $page = fn (string $path) => Http::timeout(30)->retry(5, 3000)->withUserAgent(config('soty.agent'))->get(self::DUMPS.$path)->body();
        preg_match_all('/musicbrainz-canonical-dump-\d{8}-\d{6}/', $page(''), $found);
        $name = collect($found[0])->sort()->last() ?? throw new RuntimeException('No encuentro el volcado de MusicBrainz.');
        $file = "$folder/$name.tar.zst";

        // Restos de otra importación que se quedó a medias.
        File::delete(array_diff(File::glob("$folder/*.tar.zst"), [$file]));

        if (disk_free_space($folder) + (is_file($file) ? filesize($file) : 0) < self::NEEDED) {
            throw new RuntimeException('Hacen falta 9 GB libres. Al terminar solo se queda ocupada una parte.');
        }

        $sum = strtolower(strtok($page("$name/$name.tar.zst.sha256"), " \n"));
        $this->info('Descargando el volcado: unos 2,5 GB…');
        $process = Process::forever()->run(['curl', '--fail', '--location', '--silent', '--show-error', '--proto', '=https', '--proto-redir', '=https',
            '--retry', '100', '--retry-all-errors', '--retry-delay', '5', '--continue-at', '-', '--user-agent', config('soty.agent'),
            '--output', $file, self::DUMPS."$name/$name.tar.zst"]);

        // Si ya estaba entero, curl protesta por no tener nada que pedir. Lo que decide es la suma.
        if (! is_file($file) || ! hash_equals($sum, hash_file('sha256', $file))) {
            if ($process->successful()) {
                File::delete($file);
            }
            throw new RuntimeException('La descarga no está completa. Repite la orden: '.trim($process->errorOutput()));
        }

        return $file;
    }

    private function build(FullIndex $index, SongIndex $home, string $dump): int
    {
        $this->info('Creando el buscador…');
        $csv = popen('zstd -dcq '.escapeshellarg($dump)." | tar -xOf - --wildcards --occurrence=1 '*/canonical_musicbrainz_data.csv'", 'r');

        return $index->build(
            $csv,
            $home->keys(),
            fn (int $count) => $this->line('  '.$this->number($count)),
            fn () => pclose($csv) === 0 || throw new RuntimeException('El volcado está dañado.'),
        );
    }

    private function number(int $number): string
    {
        return number_format($number, 0, ',', '.');
    }
}
