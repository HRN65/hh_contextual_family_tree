<?php

declare(strict_types=1);

use Fisharebest\Webtrees\Factories\CacheFactory;
use Fisharebest\Webtrees\Registry;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\TreeReader;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Privacy\VisibilityPolicy;
use PHPUnit\Framework\TestCase;

final class UnnamedChildTest extends TestCase
{
    public function testVisibleUnnamedInfantsRemainInThePeopleMap(): void
    {
        $tree = $GLOBALS['cft_tree'];
        $records = [
            "0 @I52_H@ INDI\n1 NAME Parent /Example/\n1 BIRT\n2 DATE 1800\n1 FAMS @F52@",
            "0 @I52_W@ INDI\n1 NAME Other /Example/\n1 BIRT\n2 DATE 1802\n1 FAMS @F52@",
            "0 @F52@ FAM\n1 HUSB @I52_H@\n1 WIFE @I52_W@\n1 CHIL @I52_SURNAME@"
                . "\n1 CHIL @I52_EMPTY@\n1 CHIL @I52_ABSENT@\n1 CHIL @I52_AGE@\n1 CHIL @I52_DEATH_ONLY@\n1 CHIL @I52_UNDATED@\n1 MARR\n2 DATE 1825",
        ];
        foreach (['SURNAME' => "\n1 NAME /Example/\n1 SEX M", 'EMPTY' => "\n1 NAME\n1 SEX F", 'ABSENT' => ''] as $case => $name) {
            $records[] = "0 @I52_$case@ INDI$name\n1 BIRT\n2 DATE 1 JAN 1830\n1 DEAT\n2 DATE 2 JAN 1830\n1 FAMC @F52@";
        }
        $records[] = "0 @I52_AGE@ INDI\n1 NAME /Example/\n1 SEX M\n1 DEAT"
            . "\n2 PLAC Fictional place\n2 AGE 1d\n2 DATE BET 1831 AND 1832\n1 FAMC @F52@";
        $records[] = "0 @I52_DEATH_ONLY@ INDI\n1 NAME /Example/\n1 DEAT"
            . "\n2 DATE 1833\n1 FAMC @F52@";
        $records[] = "0 @I52_UNDATED@ INDI\n1 NAME /Example/\n1 DEAT Y\n1 FAMC @F52@";
        foreach ($records as $record) {
            $GLOBALS['cft_importer']->importRecord($record, $tree, false);
        }
        foreach (['guest', 'member', 'admin'] as $role) {
            $_SESSION = $role === 'guest' ? [] : ['wt_user' => $GLOBALS['cft_' . $role]->id()];
            Registry::cache(new CacheFactory());
            $map = (new TreeReader(new VisibilityPolicy($tree, $GLOBALS['cft_module'])))->read('I52_H', 'F52', 2, 2026);
            foreach (['SURNAME', 'EMPTY', 'ABSENT'] as $case) {
                self::assertArrayHasKey('I52_' . $case, $map->people, $role . '/' . $case);
                $child = $map->people['I52_' . $case];
                self::assertSame(1830, $child['birth']->year);
                self::assertSame(1, $child['birth']->day);
                self::assertSame(2, $child['death']->day);
                self::assertSame('N', $child['alive']);
                self::assertSame([['I52_H', 'I52_W']], $child['biological_parent_pairs']);
            }
            foreach (['I52_DEATH_ONLY', 'I52_UNDATED'] as $id) {
                self::assertArrayHasKey($id, $map->people);
                self::assertNull($map->people[$id]['birth']);
                self::assertSame('N', $map->people[$id]['alive']);
            }
            $child = $map->people['I52_AGE'];
            self::assertNull($child['birth']);
            self::assertNull($child['recorded_birth']);
            self::assertSame('1d', $child['death_age'] ?? null);
            self::assertSame('range', $child['death']->qualifier);
            self::assertSame(1831, $child['death']->year);
            self::assertSame(1832, $child['death']->endYear);
            file_put_contents(dirname(__DIR__, 2) . '/build/issue52-people.json', json_encode($map, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        }
    }

    public function testDeathAgeDoesNotBypassFactPrivacyOrCombineConflictingValues(): void
    {
        $tree = $GLOBALS['cft_tree'];
        $cases = [
            'VISIBLE' => "\n1 DEAT\n2 AGE 1d",
            'HIDDEN' => "\n1 DEAT\n2 AGE 1d\n2 RESN confidential",
            'CONFLICT' => "\n1 DEAT\n2 AGE 1d\n1 DEAT\n2 AGE 20y",
            'TOO_LONG' => "\n1 DEAT\n2 AGE " . str_repeat('1', 33),
        ];
        foreach ($cases as $case => $death) {
            $id = 'I52_PRIV_' . $case;
            $GLOBALS['cft_importer']->importRecord("0 @$id@ INDI\n1 NAME Test /Age/"
                . "\n1 BIRT\n2 DATE 1800" . $death, $tree, false);
            foreach (['guest', 'member', 'admin'] as $role) {
                $_SESSION = $role === 'guest' ? [] : ['wt_user' => $GLOBALS['cft_' . $role]->id()];
                Registry::cache(new CacheFactory());
                $visibility = new VisibilityPolicy($tree, $GLOBALS['cft_module']);
                $reader = new \Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\PersonReader(
                    $visibility, new \Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\FamilyReader($visibility));
                $data = $reader->read(Registry::individualFactory()->make($id, $tree));
                $expected = $case === 'VISIBLE' || ($case === 'HIDDEN' && $role === 'admin');
                self::assertSame($expected ? '1d' : null, $data['death_age'] ?? null, $role . '/' . $case);
            }
        }
    }
}
