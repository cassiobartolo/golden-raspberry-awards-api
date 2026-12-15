<?php

namespace App\Helpers;

class ProducerNameHelper
{
    /**
     * Separa a string de produtores do CSV em uma lista de nomes.
     * Aceita "A, B and C", "A, B, and C" e "A and B".
     *
     * @return string[]
     */
    public static function split(string $raw): array
    {
        $names = preg_split('/\s*,\s*(?:and\s+)?|\s+and\s+/i', $raw);

        $names = array_map('trim', $names);
        $names = array_filter($names, fn(string $name) => $name !== '');

        return array_values(array_unique($names));
    }
}
