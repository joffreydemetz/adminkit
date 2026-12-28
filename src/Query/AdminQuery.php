<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\AdminKit\Query;

use JDZ\Database\Query\SelectQuery;

/**
 * SelectQuery with admin-list conveniences: category / version / keyword
 * SELECT joins and published / category / keyword WHERE filters.
 *
 * Column and table names come from the calling model (not user input), so the
 * interpolated identifiers here carry no injection surface; bound values use
 * placeholders.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class AdminQuery extends SelectQuery
{
    /** @var array<string,int> calls per filter, so a filter used twice gets its own alias / placeholder */
    private array $filterCalls = [];

    // --- SELECT helpers (add columns/joins) ---

    /**
     * Adds `a.id_category` and the category title as `category`, through a left
     * join on `#__category AS c`.
     *
     * @param string $emptyQuoted the `category` value of a row without one: an SQL literal
     *                            already quoted by the caller, e.g. $db->quote('-')
     */
    public function selectCategory(string $emptyQuoted): static
    {
        return $this
            ->select('a.id_category')
            ->select('COALESCE(c.title, ' . $emptyQuoted . ') AS category')
            ->join('left', '#__category AS c ON c.id = a.id_category');
    }

    /**
     * Adds the `a.version` column.
     */
    public function selectVersion(): static
    {
        return $this->select('a.version');
    }

    /**
     * Adds `k.keywords`: the titles of the row's keywords, in their link ordering,
     * joined by the separator (NULL when the row has none), through a left join on a
     * subquery over `{$table}_keyword` and `#__keyword`.
     *
     * @param string $table           the list's main table (`a`), e.g. '#__formation'; its link table is `{$table}_keyword`
     * @param string $foreignKey      the link table's column holding the main row id, e.g. 'id_formation'
     * @param string $separatorQuoted the GROUP_CONCAT separator: an SQL literal already quoted by the caller, e.g. $db->quote(', ')
     */
    public function selectKeywords(string $table, string $foreignKey, string $separatorQuoted): static
    {
        $sub = (new SelectQuery())
            ->select('s_p.id AS ' . $foreignKey . ', GROUP_CONCAT(DISTINCT(s_k.title) ORDER BY s_pk.ordering ASC SEPARATOR ' . $separatorQuoted . ') AS keywords')
            ->from($table . ' AS s_p')
            ->join('inner', $table . '_keyword AS s_pk ON s_pk.' . $foreignKey . ' = s_p.id')
            ->join('inner', '#__keyword AS s_k ON s_k.id = s_pk.id_keyword')
            ->group('s_p.id');

        return $this
            ->select('k.keywords')
            ->join('left', '(' . (string) $sub . ') AS k ON k.' . $foreignKey . ' = a.id');
    }

    // --- FILTER helpers (add WHERE conditions) ---

    /**
     * Keeps the published rows (1) or the unpublished ones (0); any other value adds nothing.
     *
     * @throws \JDZ\Database\Exception\QueryException when the query's WHERE glue is OR (the condition is ANDed)
     */
    public function filterPublished(int $value): static
    {
        if ($value === 1) {
            $this->where('a.published = 1');
        } elseif ($value === 0) {
            $this->where('a.published = 0');
        }
        return $this;
    }

    /**
     * Filters on `a.id_category`.
     *
     * Each further call binds its own `:id_category_2`, `:id_category_3` … (a second call overwrote the first value).
     *
     * @param int $value -1 = rows without a category (IS NULL), above 0 = that category (bound),
     *                   0 or another negative value = no condition
     *
     * @throws \JDZ\Database\Exception\QueryException when the query's WHERE glue is OR (the condition is ANDed)
     */
    public function filterCategory(int $value): static
    {
        if ($value === -1) {
            $this->where('a.id_category IS NULL');
        } elseif ($value > 0) {
            $placeholder = ':id_category' . $this->nthSuffix('category', '_');
            $this->where('a.id_category = ' . $placeholder)
                ->bindValue($placeholder, $value, 'int');
        }
        return $this;
    }

    /**
     * Keeps the rows linked to that keyword, through an inner join on
     * `{$table}_keyword AS pk`; 0 or below adds nothing. Each further call joins as
     * `pk2`, `pk3` … with `:id_keyword_2`, `:id_keyword_3` …, so the conditions add up
     * (since 1.2.0; a second call joined `pk` again).
     *
     * @param int    $value      the keyword id (bound)
     * @param string $table      the list's main table (`a`); its link table is `{$table}_keyword`
     * @param string $foreignKey the link table's column holding the main row id
     */
    public function filterKeywords(int $value, string $table, string $foreignKey): static
    {
        if ($value > 0) {
            $alias = 'pk' . $this->nthSuffix('keyword', '');
            $placeholder = ':id_keyword' . $this->nthSuffix('keyword', '_', false);
            $this->join('inner', $table . '_keyword AS ' . $alias . ' ON (' . $alias . '.' . $foreignKey . ' = a.id AND ' . $alias . '.id_keyword = ' . $placeholder . ')')
                ->bindValue($placeholder, $value, 'int');
        }
        return $this;
    }

    /**
     * '' on the first call of a filter, then $glue followed by 2, 3 …; $count = false reads the current call again.
     */
    private function nthSuffix(string $filter, string $glue, bool $count = true): string
    {
        if ($count) {
            $this->filterCalls[$filter] = ($this->filterCalls[$filter] ?? 0) + 1;
        }

        $n = $this->filterCalls[$filter] ?? 1;

        return 1 === $n ? '' : $glue . $n;
    }
}
