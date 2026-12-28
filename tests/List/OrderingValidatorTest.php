<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\AdminKit\Tests\List;

use JDZ\AdminKit\List\OrderingValidator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(OrderingValidator::class)]
class OrderingValidatorTest extends TestCase
{
    /** all gates open */
    private function valid(array $overrides = []): bool
    {
        $args = array_merge([
            'canOrder' => true,
            'total' => 5,
            'search' => '',
            'defaultOrderBy' => 'a.ordering ASC',
            'orderBy' => 'a.ordering ASC',
            'canPublish' => false,
            'published' => '',
            'validOrderingPublishedState' => '',
        ], $overrides);

        return OrderingValidator::isValid(
            $args['canOrder'],
            $args['total'],
            $args['search'],
            $args['defaultOrderBy'],
            $args['orderBy'],
            $args['canPublish'],
            $args['published'],
            $args['validOrderingPublishedState'],
        );
    }

    public function testHappyPath(): void
    {
        $this->assertTrue($this->valid());
    }

    public function testCannotOrder(): void
    {
        $this->assertFalse($this->valid(['canOrder' => false]));
    }

    public function testFewerThanTwoRows(): void
    {
        $this->assertFalse($this->valid(['total' => 1]));
    }

    public function testActiveSearchBlocks(): void
    {
        $this->assertFalse($this->valid(['search' => 'foo']));
    }

    public function testNonDefaultOrderingBlocks(): void
    {
        $this->assertFalse($this->valid(['orderBy' => 'a.title ASC']));
    }

    public function testPublishedFilterMismatchBlocksWhenPublishable(): void
    {
        // canPublish + published filter differs from the reorder-eligible state
        $this->assertFalse($this->valid([
            'canPublish' => true,
            'published' => 'N',
            'validOrderingPublishedState' => '',
        ]));
    }

    public function testPublishedFilterMatchPassesWhenPublishable(): void
    {
        $this->assertTrue($this->valid([
            'canPublish' => true,
            'published' => 'Y',
            'validOrderingPublishedState' => 'Y',
        ]));
    }

    public function testPublishedFilterIgnoredWhenNotPublishable(): void
    {
        // canPublish false -> published mismatch does not matter
        $this->assertTrue($this->valid([
            'canPublish' => false,
            'published' => 'anything',
            'validOrderingPublishedState' => '',
        ]));
    }

    /**
     * The search is the trimmed text: '0' is a search (it read as none and allowed reordering
     * a filtered list), spaces only are none (they blocked reordering).
     */
    public function testTheSearchIsItsTrimmedText(): void
    {
        $this->assertFalse($this->valid(['search' => '0']));
        $this->assertTrue($this->valid(['search' => "  \t"]));
        $this->assertTrue($this->valid(['search' => "\f"]), 'on PHP 8.5 as on 8.6');
        $this->assertFalse($this->valid(['search' => ['x']]));
        $this->assertTrue($this->valid(['search' => []]));
        $this->assertTrue($this->valid(['search' => null]));
    }
}
