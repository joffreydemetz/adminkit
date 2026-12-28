<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\AdminKit\List;

/**
 * Decides whether drag-and-drop reordering may be offered for the current list.
 *
 * Reordering is only valid when every gate passes:
 *  - the component supports ordering
 *  - there are at least two rows to reorder
 *  - no active search
 *  - the list is on its default ordering
 *  - (when the component publishes) the published filter matches the
 *    reorder-eligible published state
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
final class OrderingValidator
{
    private function __construct() {}

    /**
     * True when every gate listed above passes.
     *
     * @param bool   $canOrder                    whether the component supports ordering at all
     * @param int    $total                       the number of rows in the filtered list; below 2 there is nothing to reorder
     * @param mixed  $search                      the raw search filter; active when its trimmed text is not empty ('0' is, null and spaces only are not)
     * @param string $defaultOrderBy              the component's default ordering, e.g. 'a.ordering ASC'
     * @param mixed  $orderBy                     the list's current ordering; must be identical (===) to $defaultOrderBy, so a non-string never matches
     * @param bool   $canPublish                  whether the component has a published state; false skips the published gate
     * @param mixed  $published                   the published filter value; compared with === to $validOrderingPublishedState, so an int 1 does not match '1'
     * @param string $validOrderingPublishedState the published filter value under which reordering is offered, e.g. 'Y'
     */
    public static function isValid(
        bool $canOrder,
        int $total,
        mixed $search,
        string $defaultOrderBy,
        mixed $orderBy,
        bool $canPublish,
        mixed $published,
        string $validOrderingPublishedState,
    ): bool {
        if (!$canOrder) {
            return false;
        }

        if ($total < 2) {
            return false;
        }

        // the trimmed text: '0' is a search, spaces only are none (the list is PHP 8.6's default, form feed included)
        if (\is_scalar($search) ? '' !== trim((string) $search, " \n\r\t\v\0\f") : !empty($search)) {
            return false;
        }

        if ($defaultOrderBy !== $orderBy) {
            return false;
        }

        if ($canPublish && $published !== $validOrderingPublishedState) {
            return false;
        }

        return true;
    }
}
