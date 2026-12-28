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
 * Resolves the effective filter state for a list from its layered sources.
 *
 * Precedence (lowest to highest): defaults < session-stored < request `f_*`
 * params < forced values. The CSRF token, page and default ordering are then
 * injected. The consuming framework supplies the raw request/session values;
 * this class holds no HTTP or session coupling.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
final class FilterStateResolver
{
    private function __construct() {}

    /**
     * Pull the `f_`-prefixed filter params out of a raw request query array,
     * stripping the prefix.
     *
     * @param array<string,mixed> $query
     * @return array<string,mixed>
     */
    public static function extractFilterParams(array $query): array
    {
        $params = [];
        foreach ($query as $key => $value) {
            // PHP turns a numeric query key into an int
            $key = (string) $key;
            if (str_starts_with($key, 'f_')) {
                $params[substr($key, 2)] = $value;
            }
        }
        return $params;
    }

    /**
     * Merge the filter-state layers and inject token / page / default ordering.
     *
     * @param array<string,mixed> $defaults
     * @param array<string,mixed> $stored
     * @param array<string,mixed> $queryParams  already `f_`-stripped
     * @param array<string,mixed> $force
     * @param string              $token        the CSRF token, stored under `t`
     * @param mixed               $queryPage    raw ?page= value, or null when absent
     *                                          (null keeps the merged `page`, else 1; a given value is not cast)
     * @param string              $defaultOrderBy  set as `orderBy` when the merged one is empty
     * @return array<string,mixed>
     */
    public static function resolve(
        array $defaults,
        array $stored,
        array $queryParams,
        array $force,
        string $token,
        mixed $queryPage,
        string $defaultOrderBy,
    ): array {
        // array_replace(): an int key (from `f_1`) replaces like a string one; array_merge() renumbered it
        $data = array_replace($defaults, $stored, $queryParams, $force);

        $data['t'] = $token;
        $data['page'] = $queryPage ?? ($data['page'] ?? 1);

        if (empty($data['orderBy'])) {
            $data['orderBy'] = $defaultOrderBy;
        }

        return $data;
    }
}
