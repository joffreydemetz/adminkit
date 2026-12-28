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
 * Clamps a requested page against a result total and derives the SQL offset.
 *
 *  - nbPages = ceil(total / limit), never below 1   (1 when limit is 0 or below)
 *  - a page past the last page is pulled back to the last page, a page below 1 is raised to 1
 *  - no result is page 1 of 1, offset 0
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
final readonly class Paginator
{
    /** The page after clamping, from 1 to $nbPages. */
    public int $page;
    /** The SQL offset of that page: (page - 1) * limit, or 0. */
    public int $start;
    /** The number of pages, at least 1. */
    public int $nbPages;

    /**
     * Clamps the requested page against the total and computes the offset.
     *
     * @param int $total the result total, kept as given
     * @param int $page  the requested page, 1-based; out-of-range values are clamped
     * @param int $limit rows per page, kept as given; 0 or below gives a single page, offset 0
     */
    public function __construct(
        public int $total,
        int $page = 1,
        public int $limit = 20,
    ) {
        $this->nbPages = $total > 0 && $limit > 0 ? intdiv($total - 1, $limit) + 1 : 1;
        $this->page = max(1, min($page, $this->nbPages));
        $this->start = ($this->page - 1) * $limit;
    }
}
