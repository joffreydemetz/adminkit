<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\AdminKit\Tests\Item;

use JDZ\AdminKit\Item\DataSanitizer;
use JDZ\Form\FormData;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(DataSanitizer::class)]
class DataSanitizerTest extends TestCase
{
    private const NULL_DATETIME = '1000-01-01 00:00:00';
    private const NULL_DATE = '1000-01-01';

    private function field(string $type, string $null): object
    {
        return (object) ['Type' => $type, 'Null' => $null];
    }

    private function sanitize(array $fields, array $data): FormData
    {
        $form = new FormData($data);
        (new DataSanitizer($fields, self::NULL_DATETIME, self::NULL_DATE))->sanitize($form);
        return $form;
    }

    public function testNullableEmptyDatetimeBecomesNull(): void
    {
        $form = $this->sanitize(
            ['publishDate' => $this->field('datetime', 'YES')],
            ['publishDate' => ''],
        );

        $this->assertNull($form->get('publishDate'));
    }

    public function testNullableNullDateStringBecomesNull(): void
    {
        $form = $this->sanitize(
            ['removeDate' => $this->field('date', 'YES')],
            ['removeDate' => self::NULL_DATE],
        );

        $this->assertNull($form->get('removeDate'));
    }

    public function testNullableEmptyIntBecomesNull(): void
    {
        $form = $this->sanitize(
            ['id_category' => $this->field('smallint', 'YES')],
            ['id_category' => ''],
        );

        $this->assertNull($form->get('id_category'));
    }

    public function testNotNullEmptyIntCastToInt(): void
    {
        $form = $this->sanitize(
            ['ordering' => $this->field('smallint', 'NO')],
            ['ordering' => ''],
        );

        $this->assertSame(0, $form->get('ordering'));
    }

    public function testNotNullEmptyDecimalCastToFloat(): void
    {
        $form = $this->sanitize(
            ['price' => $this->field('decimal', 'NO')],
            ['price' => ''],
        );

        $this->assertSame(0.0, $form->get('price'));
    }

    public function testNotNullEmptyDatetimeGetsNullDate(): void
    {
        $form = $this->sanitize(
            ['createdDate' => $this->field('datetime', 'NO')],
            ['createdDate' => ''],
        );

        $this->assertSame(self::NULL_DATETIME, $form->get('createdDate'));
    }

    public function testNonEmptyValuesUntouched(): void
    {
        $form = $this->sanitize(
            [
                'title' => $this->field('varchar', 'NO'),
                'ordering' => $this->field('smallint', 'NO'),
                'publishDate' => $this->field('datetime', 'YES'),
            ],
            [
                'title' => 'Kept',
                'ordering' => '5',
                'publishDate' => '2026-07-09 10:00:00',
            ],
        );

        $this->assertEquals('Kept', $form->get('title'));
        $this->assertEquals('5', $form->get('ordering'));
        $this->assertEquals('2026-07-09 10:00:00', $form->get('publishDate'));
    }

    public function testFieldsAbsentFromDataAreSkipped(): void
    {
        $form = $this->sanitize(
            ['ghost' => $this->field('smallint', 'NO')],
            ['title' => 'Only me'],
        );

        $this->assertFalse($form->has('ghost'));
        $this->assertEquals('Only me', $form->get('title'));
    }

    /**
     * The NOT NULL branch listed the small integer types and decimal only: an empty
     * value posted for an INT, FLOAT or DOUBLE NOT NULL column reached the database as ''.
     */
    public function testNotNullEmptyIntFloatAndDoubleAreCast(): void
    {
        $form = $this->sanitize(
            ['position' => $this->field('int', 'NO'), 'ratio' => $this->field('float', 'NO'), 'amount' => $this->field('double', 'NO')],
            ['position' => '', 'ratio' => '', 'amount' => ''],
        );

        $this->assertSame(0, $form->get('position'));
        $this->assertSame(0.0, $form->get('ratio'));
        $this->assertSame(0.0, $form->get('amount'));
    }

    /**
     * MySQL 8 reports `int unsigned` (no display width): jdz/database cuts the type at "(" only,
     * so the attribute stayed and no case matched.
     */
    public function testATypeWithAttributesIsReadByItsBaseType(): void
    {
        $form = $this->sanitize(
            ['hits' => $this->field('int unsigned', 'NO'), 'rank' => $this->field('tinyint unsigned zerofill', 'NO')],
            ['hits' => '', 'rank' => ''],
        );

        $this->assertSame(0, $form->get('hits'));
        $this->assertSame(0, $form->get('rank'));
    }

    /**
     * PostgreSQL's short column listing has no `Null`: the field is left as posted, without
     * an undefined-property warning.
     */
    public function testAColumnWithoutNullabilityIsLeftAsPosted(): void
    {
        $form = $this->sanitize(
            ['position' => (object) ['Type' => 'integer']],
            ['position' => ''],
        );

        $this->assertSame('', $form->get('position'));
    }

    /**
     * Like int / float / double in 1.2.0: an empty value on a NOT NULL time, numeric or real
     * column reached the database as ''.
     */
    public function testNotNullEmptyTimeNumericAndRealAreSet(): void
    {
        $form = $this->sanitize(
            ['opens' => $this->field('time', 'NO'), 'rate' => $this->field('numeric', 'NO'), 'score' => $this->field('real', 'NO')],
            ['opens' => '', 'rate' => '', 'score' => ''],
        );

        $this->assertSame('00:00:00', $form->get('opens'));
        $this->assertSame(0.0, $form->get('rate'));
        $this->assertSame(0.0, $form->get('score'));
    }

    /** @return iterable<string,array{string,mixed,mixed}> type, posted value, stored value */
    public static function nullableValues(): iterable
    {
        yield 'a zero typed in' => ['int', '0', '0'];
        yield 'a zero from IntFilter' => ['int unsigned', 0, 0];
        yield 'a zero price' => ['decimal', '0', '0'];
        yield 'a zero float' => ['float', 0.0, 0.0];
        yield 'a text that reads 0' => ['varchar', '0', '0'];
        yield 'a box not ticked (BoolFilter)' => ['tinyint', false, 0];
        yield 'a ticked box' => ['tinyint', true, true];
        yield 'an empty text' => ['varchar', '', null];
        yield 'an empty list (ArrayFilter)' => ['varchar', [], null];
        yield 'midnight' => ['time', '00:00:00', '00:00:00'];
        yield 'no time' => ['time', '', null];
        yield 'a time' => ['time', '08:30:00', '08:30:00'];
        yield 'no date' => ['date', '', null];
        yield 'zero is no date' => ['date', '0', null];
        yield 'zero is no datetime' => ['datetime', '0', null];
        yield 'zero is no timestamp' => ['timestamp', 0, null];
        yield 'zero is no time' => ['time', '0', null];
        yield 'the null datetime, timestamp' => ['timestamp', self::NULL_DATETIME, null];
        yield 'the null datetime, datetime' => ['datetime', self::NULL_DATETIME, null];
        yield 'the null date is a text elsewhere' => ['varchar', self::NULL_DATE, self::NULL_DATE];
        yield 'a date' => ['date', '2026-12-28', '2026-12-28'];
        yield 'a timestamp' => ['timestamp', '2026-12-28 10:00:00', '2026-12-28 10:00:00'];
        yield 'an uppercase type (SQLite)' => ['DATE', '0', null];
    }

    /**
     * Any falsy value became NULL before 2.0.0: a stored 0 or midnight was lost.
     */
    #[DataProvider('nullableValues')]
    public function testNullableColumn(string $type, mixed $posted, mixed $stored): void
    {
        $form = $this->sanitize(['c' => $this->field($type, 'YES')], ['c' => $posted]);

        $this->assertArrayHasKey('c', $form->all());
        $this->assertSame($stored, $form->all()['c']);
    }

    /** @return iterable<string,array{string,mixed,mixed}> type, posted value, stored value */
    public static function notNullValues(): iterable
    {
        foreach (['bigint', 'int', 'integer', 'mediumint', 'smallint', 'tinyint'] as $type) {
            yield $type . ', empty' => [$type, '', 0];
            yield $type . ', false' => [$type, false, 0];
            yield $type . ', a number' => [$type, '12', '12'];
        }
        foreach (['decimal', 'double', 'float', 'numeric', 'real'] as $type) {
            yield $type . ', empty' => [$type, '', 0.0];
            yield $type . ', a number' => [$type, '1.50', '1.50'];
        }
        yield 'time, empty' => ['time', '', '00:00:00'];
        yield 'time' => ['time', '08:30:00', '08:30:00'];
        yield 'datetime, empty' => ['datetime', '', self::NULL_DATETIME];
        yield 'datetime' => ['datetime', '2026-12-28 10:00:00', '2026-12-28 10:00:00'];
        yield 'date, empty' => ['date', '', self::NULL_DATE];
        yield 'date' => ['date', '2026-12-28', '2026-12-28'];
        yield 'timestamp, empty: left as posted' => ['timestamp', '', ''];
        yield 'varchar, empty: left as posted' => ['varchar', '', ''];
        yield 'varchar, 0' => ['varchar', '0', '0'];
    }

    #[DataProvider('notNullValues')]
    public function testNotNullColumn(string $type, mixed $posted, mixed $stored): void
    {
        $form = $this->sanitize(['c' => $this->field($type, 'NO')], ['c' => $posted]);

        $this->assertSame($stored, $form->get('c'));
    }

    /**
     * An auto-increment id not known yet is null: the database gives it.
     */
    public function testANullValueIsLeftToTheDatabase(): void
    {
        $form = (new FormData())->set('id', null);
        (new DataSanitizer(['id' => $this->field('int', 'NO')], self::NULL_DATETIME, self::NULL_DATE))->sanitize($form);

        $this->assertNull($form->all()['id']);
    }

    /**
     * A column named by a number is an int key of the list.
     */
    public function testAColumnNamedByANumber(): void
    {
        $form = $this->sanitize([2024 => $this->field('int', 'NO')], ['2024' => '']);

        $this->assertSame(0, $form->get('2024'));
    }
}
