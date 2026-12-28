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
 * Splits a raw search string into an optional CODE and the search TEXT.
 *
 *   "hello"        -> code '',    text 'hello'
 *   "EMAIL:foo"    -> code 'EMAIL', text 'foo'
 *   "A:B:C"        -> code 'A',   text 'B:C' (the first colon separates)
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
final readonly class SearchTerm
{
    /** What trim() strips by default on PHP 8.6, the form feed included; 8.5 leaves it out. */
    private const string WHITESPACE = " \n\r\t\v\0\f";

    /** The part before the first colon, trimmed; '' when the string has no colon. */
    public string $code;
    /** The search text, trimmed: the whole string without a colon, else what follows the first one. */
    public string $text;

    /**
     * Splits the raw search string into $code and $text.
     */
    public function __construct(string $search)
    {
        [$code, $text] = str_contains($search, ':') ? explode(':', $search, 2) : ['', $search];

        $this->code = trim($code, self::WHITESPACE);
        $this->text = trim($text, self::WHITESPACE);
    }
}
