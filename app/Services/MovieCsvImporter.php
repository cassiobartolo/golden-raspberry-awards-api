<?php

namespace App\Services;

use App\Helpers\ProducerNameHelper;
use App\Models\Movie;
use App\Models\Producer;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MovieCsvImporter
{
    private const DELIMITER = ';';
    private const ESCAPE = '';

    /**
     * Caminho do CSV definido em MOVIES_CSV_PATH.
     * Aceita caminho absoluto ou relativo à raiz do projeto.
     */
    public function csvPath(): string
    {
        $path = config('movies.csv_path');

        $absoluto = str_starts_with($path, '/')
            || preg_match('/^[A-Za-z]:[\/\\\\]/', $path) === 1;

        return $absoluto ? $path : base_path($path);
    }

    public function importFromConfig(): int
    {
        return $this->import($this->csvPath());
    }

    /**
     * Importa o CSV de filmes e retorna a quantidade de filmes gravados.
     */
    public function import(string $path): int
    {
        $handle = @fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException("Nao foi possivel abrir o arquivo CSV: {$path}");
        }

        try {
            fgetcsv($handle, 0, self::DELIMITER, escape: self::ESCAPE); // descarta o cabecalho

            return DB::transaction(function () use ($handle) {
                $count = 0;

                while (($row = fgetcsv($handle, 0, self::DELIMITER, escape: self::ESCAPE)) !== false) {
                    if ($row === [null]) {
                        continue; // linha em branco
                    }

                    [$year, $title, $studios, $producers, $winner] = array_pad($row, 5, '');

                    $movie = Movie::create([
                        'year' => (int) $year,
                        'title' => trim($title),
                        'studios' => trim($studios),
                        'winner' => strtolower(trim($winner)) === 'yes',
                    ]);

                    $producerIds = array_map(
                        fn(string $name) => Producer::firstOrCreate(['name' => $name])->id,
                        ProducerNameHelper::split($producers)
                    );

                    $movie->producers()->attach($producerIds);
                    $count++;
                }

                return $count;
            });
        } finally {
            fclose($handle);
        }
    }
}
