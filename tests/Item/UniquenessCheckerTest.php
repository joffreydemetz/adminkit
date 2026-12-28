<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\AdminKit\Tests\Item;

use JDZ\AdminKit\Item\UniquenessChecker;
use JDZ\Database\Contract\DatabaseInterface;
use JDZ\Database\Contract\QueryInterface;
use JDZ\Database\ParamType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(UniquenessChecker::class)]
class UniquenessCheckerTest extends TestCase
{
    private function dbo(mixed $loadResult): DatabaseInterface
    {
        $dbo = $this->createStub(DatabaseInterface::class);
        $dbo->method('setQuery')->willReturnCallback(fn(QueryInterface $q): QueryInterface => $q);
        $dbo->method('loadResult')->willReturn($loadResult);
        return $dbo;
    }

    public function testTakenWhenRowFound(): void
    {
        $checker = new UniquenessChecker($this->dbo(7), '#__formation');

        $this->assertTrue($checker->isTaken('title', 'Existing'));
    }

    public function testNotTakenWhenNoRow(): void
    {
        $checker = new UniquenessChecker($this->dbo(null), '#__formation');

        $this->assertFalse($checker->isTaken('title', 'Fresh'));
    }

    public function testNotTakenWhenResultIsZero(): void
    {
        $checker = new UniquenessChecker($this->dbo('0'), '#__formation');

        $this->assertFalse($checker->isTaken('slug', 'fresh'));
    }

    public function testQueryReceivesBoundValueAndExclusion(): void
    {
        $dbo = $this->createStub(DatabaseInterface::class);
        $captured = null;
        $dbo->method('setQuery')->willReturnCallback(function ($q) use (&$captured) {
            $captured = $q;
            return $q;
        });
        $dbo->method('loadResult')->willReturn(null);

        (new UniquenessChecker($dbo, '#__partner'))->isTaken('title', 'X', 12);

        $this->assertStringContainsString('#__partner', (string) $captured);
        $this->assertStringContainsString('title = :value', (string) $captured);
        $this->assertStringContainsString('id <> :excludeId', (string) $captured);
        $this->assertSame(12, $captured->getBounded()[':excludeId']->value);
        $this->assertSame(ParamType::INT->value, $captured->getBounded()[':excludeId']->dataType);
    }

    public function testNoExclusionWhenIdZero(): void
    {
        $dbo = $this->createStub(DatabaseInterface::class);
        $captured = null;
        $dbo->method('setQuery')->willReturnCallback(function ($q) use (&$captured) {
            $captured = (string) $q;
            return $q;
        });
        $dbo->method('loadResult')->willReturn(null);

        (new UniquenessChecker($dbo, '#__partner'))->isTaken('title', 'X', 0);

        $this->assertStringNotContainsString('excludeId', $captured);
    }

    /**
     * A non-numeric key (a slug or code column as key) cast to 0: the value was reported free.
     */
    public function testTakenWhenTheKeyIsNotNumeric(): void
    {
        $checker = new UniquenessChecker($this->dbo('formation-alpha'), '#__formation', 'slug');

        $this->assertTrue($checker->isTaken('title', 'Existing'));
    }

    /**
     * With a slug or code key, the row being edited is left out by its key: since a
     * non-numeric key counts as taken, an int-only exclusion would report the row's own value.
     */
    public function testTheEditedRowIsExcludedByAStringKey(): void
    {
        $dbo = $this->createStub(DatabaseInterface::class);
        $captured = null;
        $dbo->method('setQuery')->willReturnCallback(function ($q) use (&$captured) {
            $captured = $q;
            return $q;
        });
        $dbo->method('loadResult')->willReturn(null);

        $checker = new UniquenessChecker($dbo, '#__formation', 'slug');
        $checker->isTaken('title', 'Existing', 'formation-alpha');

        $this->assertStringContainsString('slug <> :excludeId', (string) $captured);
        $this->assertSame('formation-alpha', $captured->getBounded()[':excludeId']->value);
        $this->assertSame(ParamType::STR->value, $captured->getBounded()[':excludeId']->dataType);

        $checker->isTaken('title', 'Existing', '');
        $this->assertStringNotContainsString('excludeId', (string) $captured, 'an empty key excludes nothing');
    }
}
