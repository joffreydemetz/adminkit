<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\AdminKit\List;

/**
 * Clamps a requested page against a result total and derives the SQL offset.
 *
 * Preserves the exact clamp behavior of the legacy list orchestration:
 *  - nbPages = ceil(total / limit), never below 1   (1 when limit is 0 or below)
 *  - a page past the last page is pulled back to the last page, a page below 1 is raised to 1
 *  - an offset that lands at or beyond the total resets to page 1 / offset 0
 *    (only when total is 0 or below)
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Paginator
{
    /** The result total, as given. */
    public readonly int $total;
    /** Rows per page, as given (0 or below: a single page, offset 0). */
    public readonly int $limit;
    /** The page after clamping, from 1 to $nbPages. */
    public readonly int $page;
    /** The SQL offset of that page: (page - 1) * limit, or 0. */
    public readonly int $start;
    /** The number of pages, at least 1. */
    public readonly int $nbPages;

    /**
     * Clamps the requested page against the total and computes the offset.
     *
     * @param int $page  the requested page, 1-based; out-of-range values are clamped
     * @param int $limit rows per page; 0 or below gives a single page
     */
    public function __construct(int $total, int $page = 1, int $limit = 20)
    {
        $this->total = $total;
        $this->limit = $limit;

        // at least one page, and never below it: no result gave 0 pages, page 1 pulled
        // back to 0 and an offset of -limit (as did a page 0 or below asked for)
        $nbPages = $limit > 0 ? max(1, (int) ceil($total / $limit)) : 1;

        if ($page > $nbPages) {
            $page = $nbPages;
        }

        if ($page < 1) {
            $page = 1;
        }

        $start = ($page - 1) * $limit;

        if ($start >= $total) {
            $page = 1;
            $start = 0;
        }

        $this->page = $page;
        $this->start = $start;
        $this->nbPages = $nbPages;
    }
}
