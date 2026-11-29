<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Keeps the best-scored models of a collection, best first. Shared by the keyword
 * search of the knowledge base and by the search for duplicate tickets.
 */
class Ranking
{
    /**
     * @template TModel of Model
     *
     * @param  Collection<int, TModel>  $models
     * @param  array<int, int>  $scores  the score of each model worth keeping, by model key
     * @return Collection<int, TModel> best score first; models with the same score keep their original order
     */
    public static function best(Collection $models, array $scores, int $limit): Collection
    {
        // arsort() is stable: two equal scores stay in the order they were given.
        arsort($scores);

        $byKey = $models->getDictionary();
        $best = [];

        foreach (array_slice(array_keys($scores), 0, $limit) as $key) {
            if (isset($byKey[$key])) {
                $best[] = $byKey[$key];
            }
        }

        return new Collection($best);
    }
}
