<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\AdminKit\Item;

use JDZ\Form\FormData;

/**
 * Coerces posted form values to match their column definitions before save:
 * empties become NULL for nullable columns (or the driver null-date for
 * not-null date columns), and on not-null columns empty integers (tinyint to
 * bigint) are cast to int, empty decimal / float / double / numeric / real to
 * float, an empty time to '00:00:00'.
 *
 * Column metadata is the `getTableColumns()` shape — objects exposing `Null`
 * ('YES'/'NO') and `Type` (column type; only its first word is read, so
 * `int unsigned` and `int(10) unsigned` are `int`). A column without `Null`
 * (PostgreSQL's short listing) is left as posted. The two null-date strings
 * come from the database driver, injected so this class stays connection-free.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class DataSanitizer
{
    /**
     * Takes the table's column list and the driver's two null dates.
     *
     * @param array<string,object> $fields        column name => metadata object (->Null, ->Type)
     * @param string               $nullDatetime  driver null datetime, e.g. '1000-01-01 00:00:00'
     * @param string               $nullDate      driver null date, e.g. '1000-01-01'
     */
    public function __construct(
        private array $fields,
        private string $nullDatetime,
        private string $nullDate,
    ) {}

    /**
     * Rewrites, in place, the posted values that have a column in the list.
     *
     * Nullable column: a falsy value becomes NULL, as does the null datetime on a
     * datetime / timestamp column, the null date on a date column and '00:00:00'
     * on a time column. NOT NULL column: a falsy value becomes 0 on an integer
     * type, 0.0 on decimal / double / float / numeric / real, '00:00:00' on time,
     * the null datetime on datetime, the null date on date; any other type is left
     * as posted, timestamp included (the null datetime is outside its range). Keys
     * $data does not have, and columns without `Null`, are skipped.
     */
    public function sanitize(FormData $data): void
    {
        foreach ($this->fields as $fieldName => $fieldInfos) {
            if (false === $data->has($fieldName)) {
                continue;
            }

            // nullability unknown: nothing to decide on
            if (!isset($fieldInfos->Null)) {
                continue;
            }

            $value = $data->get($fieldName);
            $type = strtolower((string) strtok((string) ($fieldInfos->Type ?? ''), ' ('));

            if ('YES' === $fieldInfos->Null) {
                switch ($type) {
                    case 'datetime':
                    case 'timestamp':
                        if (!$value || $this->nullDatetime === $value) {
                            $data->set($fieldName, null);
                        }
                        break;

                    case 'date':
                        if (!$value || $this->nullDate === $value) {
                            $data->set($fieldName, null);
                        }
                        break;

                    case 'time':
                        if (!$value || '00:00:00' === $value) {
                            $data->set($fieldName, null);
                        }
                        break;

                    case 'bigint':
                    case 'mediumint':
                    case 'smallint':
                    case 'tinyint':
                    case 'decimal':
                    default:
                        if (!$value) {
                            $data->set($fieldName, null);
                        }
                        break;
                }
            } else {
                switch ($type) {
                    case 'bigint':
                    case 'int':
                    case 'integer':
                    case 'mediumint':
                    case 'smallint':
                    case 'tinyint':
                        if (!$value) {
                            $data->set($fieldName, (int) $value);
                        }
                        break;

                    case 'decimal':
                    case 'double':
                    case 'float':
                    case 'numeric':
                    case 'real':
                        if (!$value) {
                            $data->set($fieldName, (float) $value);
                        }
                        break;

                    case 'time':
                        if (!$value) {
                            $data->set($fieldName, '00:00:00');
                        }
                        break;

                    case 'datetime':
                        if (!$value || $this->nullDatetime === $value) {
                            $data->set($fieldName, $this->nullDatetime);
                        }
                        break;

                    case 'date':
                        if (!$value || $this->nullDate === $value) {
                            $data->set($fieldName, $this->nullDate);
                        }
                        break;
                }
            }
        }
    }
}
