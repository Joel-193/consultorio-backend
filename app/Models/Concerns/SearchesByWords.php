<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Word search shared by the listings: every word of the term must appear in
 * at least one of the columns, ignoring case and accents (PostgreSQL unaccent).
 */
trait SearchesByWords
{
    /**
     * @param  Builder<static>  $query
     * @param  list<string>  $columns
     */
    protected function whereEveryWordMatches(Builder $query, array $columns, string $term): void
    {
        foreach (preg_split('/\s+/', trim($term), flags: PREG_SPLIT_NO_EMPTY) as $word) {
            $pattern = '%'.addcslashes($word, '%_\\').'%';

            $query->where(function (Builder $query) use ($columns, $pattern): void {
                foreach ($columns as $column) {
                    $query->orWhereRaw('unaccent('.$query->getGrammar()->wrap($column).') ilike unaccent(?)', [$pattern]);
                }
            });
        }
    }
}
