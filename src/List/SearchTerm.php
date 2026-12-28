<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\AdminKit\List;

/**
 * Splits a raw search string into an optional CODE and the search TEXT.
 *
 *   "hello"        -> code '',    text 'hello'
 *   "EMAIL:foo"    -> code 'EMAIL', text 'foo'
 *   "A:B:C"        -> code 'A',   text 'B'   (only the first two segments are read)
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class SearchTerm
{
    /** What trim() strips, the form feed included: PHP 8.6's default list, explicit so 8.2–8.5 give the same text. */
    private const WHITESPACE = " \n\r\t\v\0\f";

    /** The part before the first colon, trimmed; '' when the string has no colon. */
    public readonly string $code;
    /** The search text, trimmed: the whole string without a colon, else what lies between the first and the second colon. */
    public readonly string $text;

    /**
     * Splits the raw search string into $code and $text.
     */
    public function __construct(string $search)
    {
        $parts = explode(':', $search);

        if (1 === count($parts)) {
            $this->code = '';
            $this->text = trim($search, self::WHITESPACE);
        } else {
            $this->code = trim($parts[0], self::WHITESPACE);
            $this->text = trim($parts[1], self::WHITESPACE);
        }
    }
}
