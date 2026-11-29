<?php

namespace App\Services\Kb;

use App\Models\KbArticle;
use App\Services\Text\Keywords;
use App\Support\Ranking;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/**
 * Fallback for databases without full-text search (SQLite, used by the tests):
 * counts the keywords shared by the query and each published article.
 * Simple and predictable, good enough for a few hundred articles.
 */
class KeywordKbSearch implements KbSearch
{
    // A keyword found in the title says more than one found in the body.
    private const TITLE_WEIGHT = 3;

    public function __construct(private readonly Keywords $keywords) {}

    public function search(string $query, int $limit = 5, bool $publicOnly = false): Collection
    {
        $wanted = $this->keywords->extract($query);

        if ($wanted === []) {
            return new Collection;
        }

        $articles = KbArticle::query()
            ->published()
            ->when($publicOnly, fn (Builder $query) => $query->where('is_public', true))
            ->get();

        $scores = [];

        foreach ($articles as $article) {
            $score = $this->score($article, $wanted);

            if ($score > 0) {
                $scores[$article->id] = $score;
            }
        }

        // Best score first; articles with the same score keep their original order.
        return Ranking::best($articles, $scores, $limit);
    }

    /**
     * @param  list<string>  $wanted
     */
    private function score(KbArticle $article, array $wanted): int
    {
        $title = $this->keywords->extract($article->title);
        $content = $this->keywords->extract(Str::limit($article->content, 5000, ''));

        return count(array_intersect($wanted, $title)) * self::TITLE_WEIGHT
            + count(array_intersect($wanted, $content));
    }
}
