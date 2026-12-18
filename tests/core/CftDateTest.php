<?php

declare(strict_types=1);

use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\CftDate;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\Union;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CftDateTest extends TestCase
{
    public static function dates(): iterable
    {
        yield ['14 FEB 1900', 'exact', 1900, 2, 14, null];
        yield ['1900', 'exact', 1900, 0, 0, null];
        yield ['ABT 1900', 'estimated', 1900, 0, 0, null];
        yield ['EST 1900', 'estimated', 1900, 0, 0, null];
        yield ['CAL 1900', 'estimated', 1900, 0, 0, null];
        yield ['BEF 1900', 'before', 1900, 0, 0, null];
        yield ['TO 1900', 'before', 1900, 0, 0, null];
        yield ['AFT 1900', 'after', 1900, 0, 0, null];
        yield ['FROM 1900', 'after', 1900, 0, 0, null];
        yield ['BET 1803 AND 1805', 'range', 1803, 0, 0, 1805];
        yield ['FROM 1820 TO 1830', 'range', 1820, 0, 0, 1830];
        yield ['@#DJULIAN@ 1 JAN 1800', 'exact', 1800, 1, 12, null];
    }

    #[DataProvider('dates')]
    public function testRecordedDates(string $original, string $qualifier, int $year, int $month,
        int $day, int|null $end): void
    {
        $date = CftDate::fromGedcom($original);
        self::assertNotNull($date);
        self::assertSame([$qualifier, $year, $month, $day, $end, $original],
            [$date->qualifier, $date->year, $date->month, $date->day, $date->endYear, $date->original]);
        self::assertGreaterThan(0, $date->sortValue);
        self::assertSame($original, $date->original); // No calendar conversion/estimate overwrites the record.
    }

    public function testMissingTextOnlyAndInvalidDates(): void
    {
        foreach (['', '(unknown)', 'FEB', 'NOT A DATE'] as $date) {
            self::assertNull(CftDate::fromGedcom($date));
        }
        self::assertSame('estimated', CftDate::fromGedcom('@#DJULIAN@ 1800')?->qualifier);
        self::assertSame(CftDate::fromGedcom('12 JAN 1800')?->sortValue,
            CftDate::fromGedcom('@#DJULIAN@ 1 JAN 1800')?->sortValue);
    }

    public function testLegendClarifiesRangesAndBiologicalDescendants(): void
    {
        $messages = \Hartenthaler\Webtrees\Module\ContextualFamilyTree\Presentation\RendererMessages::legend();
        foreach (['Alive or died with no recorded descendants', 'With partner but no recorded descendants',
            'With recorded descendants'] as $key) {
            self::assertStringContainsString('biological descendants', $messages[$key]);
        }
        $tools = \Hartenthaler\Webtrees\Module\ContextualFamilyTree\Presentation\RendererMessages::tools();
        self::assertStringContainsString('BET 1800 AND 1810', $tools['dateRanges']);
    }

    public function testUnionMergeMatchesOriginalChronology(): void
    {
        $a = new Union('I2', 'D', CftDate::fromGedcom('1920'), CftDate::fromGedcom('1925'));
        $b = new Union('I2', 'A', CftDate::fromGedcom('1930'), CftDate::fromGedcom('1935'));
        $merged = $a->merge($b);
        self::assertSame('A', $merged->status);
        self::assertSame(1920, $merged->date?->year);
        self::assertSame(1935, $merged->split?->year);
        self::assertSame($a, $a->merge(new Union('I2', 'O', null, null)));
        self::assertSame('A', $b->merge($a)->status);
        self::assertSame('A', $b->merge(new Union('I2', 'D', null, null))->status);
        self::assertSame('A', (new Union('I2', 'D', null, null))->merge(new Union('I2', 'A', null, null))->status);
    }
}
