<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AwardIntervalService
{
    /**
     * @return array{min: array<int, array>, max: array<int, array>}
     */
    public function calculate(): array
    {
        $intervals = $this->intervals($this->winningYearsByProducer());

        if ($intervals->isEmpty()) {
            return ['min' => [], 'max' => []];
        }

        $shortest = $intervals->min('interval');
        $longest = $intervals->max('interval');

        return [
            'min' => $intervals->where('interval', $shortest)->values()->all(),
            'max' => $intervals->where('interval', $longest)->values()->all(),
        ];
    }

    /**
     * Anos de vitoria de cada produtor, em ordem crescente.
     *
     * @return Collection<string, Collection<int, int>>
     */
    private function winningYearsByProducer(): Collection
    {
        return DB::table('movie_producer as mp')
            ->join('movies as m', 'm.id', '=', 'mp.movie_id')
            ->join('producers as p', 'p.id', '=', 'mp.producer_id')
            ->where('m.winner', true)
            ->orderBy('p.name')
            ->orderBy('m.year')
            ->get(['p.name', 'm.year'])
            ->groupBy('name')
            ->map(fn(Collection $rows) => $rows->pluck('year')->map(fn($year) => (int) $year));
    }

    /**
     * Intervalos entre vitorias consecutivas de cada produtor.
     *
     * @param  Collection<string, Collection<int, int>>  $yearsByProducer
     * @return Collection<int, array>
     */
    private function intervals(Collection $yearsByProducer): Collection
    {
        return $yearsByProducer
            ->filter(fn(Collection $years) => $years->count() > 1)
            ->flatMap(function (Collection $years, string $producer) {
                return $years->values()->sliding(2)->map(fn(Collection $pair) => [
                    'producer' => $producer,
                    'interval' => $pair->last() - $pair->first(),
                    'previousWin' => $pair->first(),
                    'followingWin' => $pair->last(),
                ]);
            })
            ->values();
    }
}
