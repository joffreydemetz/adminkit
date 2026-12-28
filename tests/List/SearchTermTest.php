<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\AdminKit\Tests\List;

use JDZ\AdminKit\List\SearchTerm;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SearchTerm::class)]
class SearchTermTest extends TestCase
{
    public function testPlainSearchHasNoCode(): void
    {
        $t = new SearchTerm('  hello world  ');

        $this->assertEquals('', $t->code);
        $this->assertEquals('hello world', $t->text);
    }

    public function testCodePrefix(): void
    {
        $t = new SearchTerm('EMAIL: foo@bar.com ');

        $this->assertEquals('EMAIL', $t->code);
        $this->assertEquals('foo@bar.com', $t->text);
    }

    public function testTheFirstColonSeparates(): void
    {
        $t = new SearchTerm('A:B:C');

        $this->assertEquals('A', $t->code);
        $this->assertEquals('B:C', $t->text);
    }

    public function testEmptyString(): void
    {
        $t = new SearchTerm('');

        $this->assertEquals('', $t->code);
        $this->assertEquals('', $t->text);
    }

    public function testTrailingColonYieldsEmptyText(): void
    {
        $t = new SearchTerm('ID:');

        $this->assertEquals('ID', $t->code);
        $this->assertEquals('', $t->text);
    }

    /**
     * PHP 8.6's trim() strips the form feed, 8.2–8.5's did not: the explicit list gives
     * the same text on every version.
     */
    public function testTheFormFeedIsTrimmedOnEveryPhpVersion(): void
    {
        $this->assertSame('hello', (new SearchTerm("\fhello\f"))->text);
        $this->assertSame('foo', (new SearchTerm("EMAIL:\ffoo\f"))->text);
    }

    /**
     * The code was kept with its spaces: ' EMAIL :foo' gave ' EMAIL ', which matches no code.
     */
    public function testTheCodeIsTrimmed(): void
    {
        $t = new SearchTerm(' EMAIL :foo');

        $this->assertSame('EMAIL', $t->code);
        $this->assertSame('foo', $t->text);
    }
}
