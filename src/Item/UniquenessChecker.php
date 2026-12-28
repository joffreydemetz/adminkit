<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\AdminKit\Item;

use JDZ\Database\Contract\DatabaseInterface;
use JDZ\Database\Query\SelectQuery;

/**
 * Checks whether a column value is already taken in a table, optionally
 * excluding the row currently being edited.
 *
 * The column name is supplied by the model (title / slug / ...), never by user
 * input, so its interpolation into the WHERE clause carries no injection risk;
 * the compared value is bound.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
final readonly class UniquenessChecker
{
    /**
     * @param string $table     the table to search, from the model, e.g. '#__formation'
     * @param string $keyColumn the table's key column, selected and used by $excludeId
     */
    public function __construct(
        private DatabaseInterface $dbo,
        private string $table,
        private string $keyColumn = 'id',
    ) {}

    /**
     * True when another row already holds this value in the given column: a row was found, its key being
     * non-numeric (a slug or code key) or a number above 0.
     *
     * @param string $column    the column to check, from the model (interpolated, never user input)
     * @param string $value     the value looked for, bound
     * @param int|string $excludeId the key of the row being edited, left out of the search: an id above 0, or the
     *                              non-empty key of a slug / code keyed table; 0 or below and '' exclude nothing
     */
    public function isTaken(string $column, string $value, int|string $excludeId = 0): bool
    {
        $query = (new SelectQuery())
            ->select($this->keyColumn)
            ->from($this->table)
            ->where($column . ' = :value')
            ->bindValue(':value', $value);

        if (\is_int($excludeId) ? $excludeId > 0 : '' !== $excludeId) {
            $query->where($this->keyColumn . ' <> :excludeId')
                ->bindValue(':excludeId', $excludeId, \is_int($excludeId) ? 'int' : 'string');
        }

        $this->dbo->setQuery($query);

        $key = $this->dbo->loadResult();

        if (null === $key || false === $key || '' === $key) {
            return false;
        }

        // a non-numeric key casts to 0: it is a row all the same
        return !is_numeric($key) || (int) $key > 0;
    }
}
