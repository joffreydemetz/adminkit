<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\AdminKit\Item;

use JDZ\Form\FormData;

/**
 * Coerces posted form values to match their column definitions before save:
 * empties become NULL for nullable columns; on not-null columns an empty integer
 * (tinyint to bigint) becomes 0, an empty decimal / float / double / numeric /
 * real 0.0, an empty time '00:00:00', an empty date the driver's null date.
 *
 * Column metadata is the `getTableColumns()` shape — objects exposing `Null`
 * ('YES'/'NO') and `Type` (column type; only its first word is read, so
 * `int unsigned` and `int(10) unsigned` are `int`). A column without `Null`
 * (PostgreSQL's short listing) is left as posted. The two null-date strings
 * come from the database driver, injected so this class stays connection-free.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
final readonly class DataSanitizer
{
    /**
     * Takes the table's column list and the driver's two null dates.
     *
     * @param array<int|string,object{Null?: string, Type?: string}> $fields column name => metadata object
     * @param string $nullDatetime driver null datetime, e.g. '1000-01-01 00:00:00'
     * @param string $nullDate     driver null date, e.g. '1000-01-01'
     */
    public function __construct(
        private array $fields,
        private string $nullDatetime,
        private string $nullDate,
    ) {}

    /**
     * Rewrites, in place, the posted values that have a column in the list.
     *
     * Nullable column: '', null and an empty list become NULL, false becomes 0 and
     * every other value is kept, `0` and '0' included. On the date and time types
     * any falsy value becomes NULL, as do the null datetime (datetime, timestamp)
     * and the null date (date); midnight is a time like any other.
     *
     * NOT NULL column: a falsy value becomes 0 on an integer type, 0.0 on decimal /
     * double / float / numeric / real, '00:00:00' on time, the null datetime on
     * datetime, the null date on date; any other type is left as posted, timestamp
     * included (the null datetime is outside its range).
     *
     * Keys $data does not have or holds as null, and columns without `Null`, are
     * skipped.
     */
    public function sanitize(FormData $data): void
    {
        foreach ($this->fields as $name => $column) {
            // PHP turns a numeric column name into an int key
            $name = (string) $name;

            // nullability unknown: nothing to decide on
            if (!isset($column->Null) || !$data->has($name)) {
                continue;
            }

            $type = strtolower((string) strtok($column->Type ?? '', ' ('));
            $value = $data->get($name);

            $data->set($name, 'YES' === $column->Null ? $this->nullable($type, $value) : $this->notNull($type, $value));
        }
    }

    private function nullable(string $type, mixed $value): mixed
    {
        return match ($type) {
            'datetime', 'timestamp' => $this->nullDatetime === $value ? null : ($value ?: null),
            'date' => $this->nullDate === $value ? null : ($value ?: null),
            'time' => $value ?: null,
            default => match ($value) {
                '', null, [] => null,
                // bound as a string, false is '': refused by a number column
                false => 0,
                default => $value,
            },
        };
    }

    private function notNull(string $type, mixed $value): mixed
    {
        return match ($type) {
            'bigint', 'int', 'integer', 'mediumint', 'smallint', 'tinyint' => $value ?: 0,
            'decimal', 'double', 'float', 'numeric', 'real' => $value ?: 0.0,
            'time' => $value ?: '00:00:00',
            'datetime' => $value ?: $this->nullDatetime,
            'date' => $value ?: $this->nullDate,
            default => $value,
        };
    }
}
