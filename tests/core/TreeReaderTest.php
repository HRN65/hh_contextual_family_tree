<?php

declare(strict_types=1);

use Fisharebest\Webtrees\Factories\CacheFactory;
use Fisharebest\Webtrees\Registry;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\FamilyReader;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\PersonReader;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\TreeReader;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\GenerationLimits;
use CftTests\Support\ReaderRequest;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Privacy\VisibilityPolicy;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;

final class TreeReaderTest extends TestCase
{
    private function role(string $role): VisibilityPolicy
    {
        $_SESSION = $role === 'guest' ? [] : ['wt_user' => $GLOBALS['cft_' . $role]->id()];
        Registry::cache(new CacheFactory());
        return new VisibilityPolicy($GLOBALS['cft_tree'], $GLOBALS['cft_module']);
    }

    protected function setUp(): void
    {
        $this->role('admin');
        $GLOBALS['cft_module']->setEnabled(true);
    }

    public function testFourRootCasesAndExplicitSelection(): void
    {
        $reader = new TreeReader($this->role('admin'));
        $own = $reader->rootFamilies('I_MULTI');
        self::assertSame(['F_MULTI1', 'F_MULTI2', 'F_MULTI3', 'F_ANUL_DATED'], array_column($own->choices, 'xref'));
        self::assertNull($own->focus);
        self::assertSame('F_MULTI2', $reader->rootFamilies('I_MULTI', 'F_MULTI2')->selected);
        self::assertCount(3, $reader->rootFamilies('I_MULTI', 'F_MULTI2')->choices);
        self::assertSame('I_SPOUSE2', $reader->read('I_MULTI', 'F_MULTI2', 1, 2026)->wife);
        $parents = $reader->rootFamilies('I_ROOT');
        self::assertSame('F_ROOT', $parents->selected);
        self::assertSame('I_ROOT', $parents->focus);
        self::assertSame('I_ROOT', $reader->rootFamilies('I_ROOT', 'F_ROOT')->focus);
        $none = $reader->rootFamilies('I_ABT');
        self::assertNull($none->selected);
        self::assertNotEmpty($none->message);
        self::assertNull($reader->rootFamilies('I_FATHER_ONLY')->selected);
    }

    public function testRootChoicesFollowBothPartnersAndRevalidateVisiblePaths(): void
    {
        $reader = new TreeReader($this->role('admin'));
        $next = $reader->rootFamilies('I_MULTI', 'F_ANUL_DATED');
        self::assertSame('F_ANUL_DATED', $next->selected);
        self::assertNull($next->focus);
        self::assertContains('F_DIV_UNDATED', array_column($next->choices, 'xref'));
        self::assertContains('F_MULTI1', array_column($next->choices, 'xref'));
        self::assertNotContains('F_MULTI2', array_column($next->choices, 'xref'));
        $map = $reader->read('I_MULTI', 'F_DIV_UNDATED', 1, 2026);
        self::assertSame(['I_ANUL', 'I_DIV'], [$map->husband, $map->wife]);
        self::assertNull($map->selection->focus);
        self::assertSame(count($next->choices), count(array_unique(array_column($next->choices, 'xref'))));
        foreach ($next->choices as $choice) {
            self::assertStringContainsString(' + ', $choice['label']);
        }
        $pdo = class_exists(Fisharebest\Webtrees\Schema\WebtreesSchema::class)
            ? Fisharebest\Webtrees\DB::connection()->pdo() : Fisharebest\Webtrees\DB::connection()->getPdo();
        $select = $pdo->prepare('SELECT f_gedcom FROM wt_families WHERE f_id=? AND f_file=?');
        $select->execute(['F_ANUL_DATED', $GLOBALS['cft_tree']->id()]);
        $original = $select->fetchColumn();
        $update = $pdo->prepare('UPDATE wt_families SET f_gedcom=? WHERE f_id=? AND f_file=?');
        $update->execute([str_replace('1 WIFE @I_SPOUSE1@', "1 WIFE @I_SPOUSE1@\n2 RESN confidential", $original),
            'F_ANUL_DATED', $GLOBALS['cft_tree']->id()]);
        try {
            $reader = new TreeReader($this->role('member'));
            self::assertNotContains('F_ANUL_DATED', array_column($reader->rootFamilies('I_MULTI')->choices, 'xref'));
            $this->expectException(Fisharebest\Webtrees\Http\Exceptions\HttpNotFoundException::class);
            $reader->rootFamilies('I_MULTI', 'F_DIV_UNDATED');
        } finally {
            $update->execute([$original, 'F_ANUL_DATED', $GLOBALS['cft_tree']->id()]);
            $this->role('admin');
        }
    }

    public function testInitialRootAndChoicesUseStoredFamilyOrderWithoutDates(): void
    {
        foreach ([
            "0 @I_ROOTSORT_M@ INDI\n1 NAME Initial /Partner/\n1 BIRT\n2 DATE 1800"
                . "\n1 FAMS @F_ROOTSORT_UNKNOWN@\n1 FAMS @F_ROOTSORT_B@\n1 FAMS @F_ROOTSORT_A@",
            "0 @I_ROOTSORT_F@ INDI\n1 NAME Other /Partner/\n1 BIRT\n2 DATE 1800"
                . "\n1 FAMS @F_ROOTSORT_UNKNOWN@\n1 FAMS @F_ROOTSORT_B@\n1 FAMS @F_ROOTSORT_A@",
            "0 @F_ROOTSORT_UNKNOWN@ FAM\n1 HUSB @I_ROOTSORT_M@\n1 WIFE @I_ROOTSORT_F@",
            "0 @F_ROOTSORT_B@ FAM\n1 HUSB @I_ROOTSORT_M@\n1 WIFE @I_ROOTSORT_F@\n1 MARR\n2 DATE 1820",
            "0 @F_ROOTSORT_A@ FAM\n1 HUSB @I_ROOTSORT_M@\n1 WIFE @I_ROOTSORT_F@\n1 MARR\n2 DATE 1820",
        ] as $record) {
            $GLOBALS['cft_importer']->importRecord($record, $GLOBALS['cft_tree'], false);
        }
        $reader = new TreeReader($this->role('admin'));
        $selection = $reader->rootFamilies('I_ROOTSORT_M');
        self::assertSame('F_ROOTSORT_UNKNOWN', $selection->selected);
        self::assertSame(['F_ROOTSORT_UNKNOWN', 'F_ROOTSORT_B', 'F_ROOTSORT_A'], array_column($selection->choices, 'xref'));
        self::assertSame('Initial Partner + Other Partner', $selection->choices[0]['label']);
        self::assertSame($selection->selected, $reader->rootFamilies('I_ROOTSORT_F')->selected);
    }

    public function testBiologicalPedigreeAndFirstCompleteParents(): void
    {
        $visibility = $this->role('admin');
        $reader = new FamilyReader($visibility);
        foreach (['I_ADOPTED', 'I_FOSTER'] as $id) {
            $person = Registry::individualFactory()->make($id, $visibility->tree);
            self::assertSame(['', ''], $reader->parents($person)['selected']);
        }
        $person = Registry::individualFactory()->make('I_AMBIG', $visibility->tree);
        $parents = $reader->parents($person);
        self::assertSame(['I_GRANDPA', 'I_GRANDMA'], $parents['selected']);
        self::assertCount(2, $parents['pairs']);
        self::assertCount(1, $reader->warningsForAncestry());
        $partial = Registry::individualFactory()->make('I_FATHER_ONLY', $visibility->tree);
        self::assertSame(['I_ANUL', ''], $reader->parents($partial)['selected']);
    }

    public function testParentChoiceWarningRequiresDisplayedParents(): void
    {
        foreach ([
            "0 @I_WARN0@ INDI\n1 NAME Warning /Root/\n1 FAMS @F_WARN0@\n1 FAMC @F_WARN1@",
            "0 @I_WARN_SPOUSE@ INDI\n1 NAME Warning /Spouse/\n1 FAMS @F_WARN0@",
            "0 @I_WARN1@ INDI\n1 NAME Warning /Parent/\n1 FAMC @F_WARN2@",
            "0 @I_WARN2@ INDI\n1 NAME Warning /Grandparent/\n1 FAMC @F_WARN3@",
            "0 @F_WARN0@ FAM\n1 HUSB @I_WARN0@\n1 WIFE @I_WARN_SPOUSE@",
            "0 @F_WARN1@ FAM\n1 HUSB @I_WARN1@\n1 CHIL @I_WARN0@",
            "0 @F_WARN2@ FAM\n1 HUSB @I_WARN2@\n1 CHIL @I_WARN1@",
            "0 @F_WARN3@ FAM\n1 HUSB @I_AMBIG@\n1 CHIL @I_WARN2@",
        ] as $record) {
            $GLOBALS['cft_importer']->importRecord($record, $GLOBALS['cft_tree'], false);
        }
        $reader = new TreeReader($this->role('admin'));
        $short = $reader->read('I_WARN0', null, 2, 2026);
        self::assertArrayHasKey('I_AMBIG', $short->people); // Internal buffer, not a displayed couple.
        $parentWarnings = static fn (array $warnings): array => array_values(array_filter($warnings,
            static fn (string $warning): bool => str_contains($warning, 'parent-family links')));
        self::assertSame([], $parentWarnings($short->warnings));
        self::assertSame([], $parentWarnings($reader->read('I_WARN0', null, 3, 2026)->warnings));
        self::assertCount(1, $parentWarnings($reader->read('I_WARN0', null, 4, 2026)->warnings));
    }

    public function testUnionStatusesAndRepeatedCouples(): void
    {
        $visibility = $this->role('admin');
        $reader = new FamilyReader($visibility);
        foreach (['F_MULTI1' => 'D', 'F_MULTI2' => 'A', 'F_MULTI3' => 'M',
            'F_NO_MARR' => 'O', 'F_DIV_UNDATED' => 'D', 'F_ANUL_DATED' => 'A'] as $id => $status) {
            $family = Registry::familyFactory()->make($id, $visibility->tree);
            self::assertSame($status, $reader->union($family, 'unused')->status);
        }
        $person = Registry::individualFactory()->make('I_GRANDPA', $visibility->tree);
        $unions = $reader->unions($person);
        $aunt = array_values(array_filter($unions, static fn ($union) => $union->spouse === 'I_AUNT'));
        self::assertCount(1, $aunt);
        self::assertSame('M', $aunt[0]->status);
        self::assertSame(1946, $aunt[0]->date?->year);
        self::assertNotEmpty($reader->warnings);
    }

    public function testReaderExportsBoundedDeterministicReferenceInput(): void
    {
        $reader = new TreeReader($this->role('admin'));
        $result = $reader->read('I_ROOT', null, 2, 2026);
        self::assertArrayHasKey('I_SHARED_M', $result->people);
        self::assertArrayHasKey('I_SHARED_F', $result->people);
        self::assertSame(1, count(array_filter(array_keys($result->people), fn ($id) => $id === 'I_SHARED_M')));
        self::assertArrayNotHasKey('I_ADOPTED', $result->people);
        self::assertArrayNotHasKey('I_FOSTER', $result->people);
        self::assertSame('F_ROOT', $result->selection->selected);
        self::assertSame(4, $result->jsonSerialize()['generations']);
        self::assertSame(json_encode($result), json_encode($reader->read('I_ROOT', null, 2, 2026)));
        $expected = json_decode(file_get_contents(dirname(__DIR__) . '/reference/fixtures/cft-test-people.json'), true);
        self::assertSame($expected, json_decode(json_encode($result, JSON_THROW_ON_ERROR), true));
        // All links refer only to records which the current user is allowed to see.
        foreach ($result->people as $person) {
            foreach ([$person['father'], $person['mother']] as $id) {
                if ($id !== '') {
                    self::assertTrue(Registry::individualFactory()->make($id, $GLOBALS['cft_tree'])->canShow());
                }
            }
        }
        $directory = dirname(__DIR__, 2) . '/build';
        if (!is_dir($directory)) {
            mkdir($directory, 0777, true);
        }
        file_put_contents($directory . '/cft-test-people.json', json_encode($result, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    }

    public function testCallNamesAndStarRemovalUseOnlyVisibleNameFacts(): void
    {
        $cases = [
            ['Anna Maria* /Call/', "\n2 _RUFNAME Lina", 'Lina'],
            ['Anna Maria* /Call/', '', 'Maria'],
            ['Anne* Marie* /Call/', '', 'Anne Marie'],
            ['Anna Maria /Call/', "\n2 GIVN Anna Maria*", 'Maria'],
            ['Anna Maria /Call/', '', ''],
        ];
        foreach ($cases as $index => [$name, $attributes, $expected]) {
            $xref = 'I_CALL_' . $index;
            $GLOBALS['cft_importer']->importRecord("0 @$xref@ INDI\n1 NAME $name$attributes\n1 BIRT\n2 DATE 1800",
                $GLOBALS['cft_tree'], false);
            foreach (['guest', 'member', 'admin'] as $role) {
                $visibility = $this->role($role);
                $person = Registry::individualFactory()->make($xref, $visibility->tree);
                $data = (new PersonReader($visibility, new FamilyReader($visibility)))->read($person);
                self::assertSame($expected, $data['name_parts'][3]);
                self::assertStringNotContainsString('*', json_encode($data, JSON_THROW_ON_ERROR));
                self::assertSame(str_replace('*', '', str_replace('/', '', $name)), $visibility->name($person));
            }
        }
        $GLOBALS['cft_importer']->importRecord("0 @I_CALL_HIDDEN@ INDI\n1 NAME Secret Call* /Hidden/"
            . "\n2 _RUFNAME Confidential\n2 RESN confidential\n1 BIRT\n2 DATE 1800", $GLOBALS['cft_tree'], false);
        foreach (['guest', 'member', 'admin'] as $role) {
            $visibility = $this->role($role);
            $person = Registry::individualFactory()->make('I_CALL_HIDDEN', $visibility->tree);
            $data = (new PersonReader($visibility, new FamilyReader($visibility)))->read($person);
            self::assertSame($role === 'admin' ? 'Confidential' : '', $data['name_parts'][3]);
            if ($role !== 'admin') {
                self::assertStringNotContainsString('Secret', json_encode($data));
                self::assertStringNotContainsString('Confidential', json_encode($data));
            }
        }
    }

    public function testSexCodesUseOnlyVisibleFactsAndKeepUnknownSeparateFromOther(): void
    {
        $records = ['M' => 'M', 'F' => 'F', 'X' => 'O', 'U' => 'U', 'Z' => 'U', '' => 'U'];
        foreach ($records as $sex => $expected) {
            $xref = 'I_SEX_' . ($sex === '' ? 'ABSENT' : $sex);
            $GLOBALS['cft_importer']->importRecord('0 @' . $xref . "@ INDI\n1 NAME Visible /Sex/\n1 BIRT\n2 DATE 1800"
                . ($sex === '' ? '' : "\n1 SEX " . $sex), $GLOBALS['cft_tree'], false);
            foreach (['guest', 'member', 'editor', 'manager', 'admin'] as $role) {
                $visibility = $this->role($role);
                $person = Registry::individualFactory()->make($xref, $visibility->tree);
                self::assertNotNull($person);
                $reader = new PersonReader($visibility, new FamilyReader($visibility));
                self::assertSame($expected, $reader->read($person)['sex'], $role . '/' . $sex);
            }
        }
        $GLOBALS['cft_importer']->importRecord("0 @I_SEX_PRIVATE@ INDI\n1 NAME Visible /SexFact/\n1 BIRT\n2 DATE 1800"
            . "\n1 SEX X\n2 RESN confidential", $GLOBALS['cft_tree'], false);
        foreach (['guest', 'member', 'editor', 'manager', 'admin'] as $role) {
            $visibility = $this->role($role);
            $person = Registry::individualFactory()->make('I_SEX_PRIVATE', $visibility->tree);
            self::assertNotNull($person);
            $data = (new PersonReader($visibility, new FamilyReader($visibility)))->read($person);
            self::assertSame(in_array($role, ['manager', 'admin'], true) ? 'O' : 'U', $data['sex'], $role);
        }
    }

    public function testFamilyRolesDoNotDependOnSex(): void
    {
        foreach ([['X', 'F'], ['M', 'X'], ['X', 'X'], ['F', 'M']] as $index => [$hSex, $wSex]) {
            $h = 'I_ROLE_H' . $index;
            $w = 'I_ROLE_W' . $index;
            $child = 'I_ROLE_CHILD' . $index;
            $family = 'F_ROLE' . $index;
            foreach (["0 @$h@ INDI\n1 NAME Left /Partner/\n1 SEX $hSex\n1 BIRT\n2 DATE 1800\n1 FAMS @$family@",
                "0 @$w@ INDI\n1 NAME Right /Partner/\n1 SEX $wSex\n1 BIRT\n2 DATE 1800\n1 FAMS @$family@",
                "0 @$child@ INDI\n1 NAME Child /Other/\n1 SEX X\n1 BIRT\n2 DATE 1830\n1 FAMC @$family@",
                "0 @$family@ FAM\n1 HUSB @$h@\n1 WIFE @$w@\n1 CHIL @$child@\n1 MARR\n2 DATE 1825"] as $record) {
                $GLOBALS['cft_importer']->importRecord($record, $GLOBALS['cft_tree'], false);
            }
            foreach (['guest', 'member', 'admin'] as $role) {
                $data = (new TreeReader($this->role($role)))->read($h, $family, 1, 2026);
                self::assertSame($h, $data->husband);
                self::assertSame($w, $data->wife);
                self::assertSame($hSex === 'X' ? 'O' : $hSex, $data->people[$h]['sex']);
                self::assertSame($wSex === 'X' ? 'O' : $wSex, $data->people[$w]['sex']);
                self::assertSame('O', $data->people[$child]['sex']);
                self::assertSame([$h, $w], [$data->people[$child]['father'], $data->people[$child]['mother']]);
            }
        }
    }

    public function testVitalFallbackAndUndatedVisibleDeath(): void
    {
        $visibility = $this->role('admin');
        $reader = new PersonReader($visibility, new FamilyReader($visibility));
        $person = Registry::individualFactory()->make('I_CHR', $visibility->tree);
        $data = $reader->read($person);
        self::assertSame('CHR', $data['birth_fallback']);
        self::assertSame('BURI', $data['death_fallback']);
        self::assertSame('estimated', $data['birth']->qualifier);
        self::assertSame('5 MAY 1901', $data['recorded_birth']);
        self::assertSame('N', $data['alive']);
        $person = Registry::individualFactory()->make('I_VITAL', $visibility->tree);
        self::assertSame('N', $reader->read($person)['alive']);
    }

    public function testRoleMatrixProtectsRecordsNamesLinksFactsAndInference(): void
    {
        foreach (['guest', 'member', 'admin'] as $role) {
            $visibility = $this->role($role);
            $familyReader = new FamilyReader($visibility);
            $people = new PersonReader($visibility, $familyReader);
            $private = Registry::individualFactory()->make('I_PRIVATE', $visibility->tree);
            $confidential = Registry::individualFactory()->make('I_CONF', $visibility->tree);
            self::assertSame($role !== 'guest', $visibility->person($private), $role);
            self::assertSame($role === 'admin', $visibility->person($confidential), $role);
            $name = $people->read(Registry::individualFactory()->make('I_NAME', $visibility->tree));
            $serialized = json_encode($name, JSON_THROW_ON_ERROR);
            self::assertSame($role === 'admin', str_contains($serialized, 'Hidden'), $role);
            $linked = Registry::individualFactory()->make('I_LINK', $visibility->tree);
            self::assertSame($role === 'admin' ? ['I_NAME', 'I_SAFE'] : ['', ''],
                $familyReader->parents($linked)['selected']);
            $vital = $people->read(Registry::individualFactory()->make('I_VITAL', $visibility->tree));
            self::assertSame($role === 'admin' ? 'N' : 'Y', $vital['alive']);
            self::assertCount($role === 'admin' ? 2 : 1, $vital['life_events']); // CHR + allowed CENS only
            foreach ($vital['life_events'] as $date) {
                self::assertNotSame('before', $date->qualifier);
                self::assertNotSame(1990, $date->year); // PROB is posthumous
            }
        }
    }

    public function testPrivateRelationshipsPreferenceCannotBypassVisibleFacts(): void
    {
        $tree = $GLOBALS['cft_tree'];
        $original = $tree->getPreference('SHOW_PRIVATE_RELATIONSHIPS');
        try {
            foreach (['0', '1'] as $setting) {
                $tree->setPreference('SHOW_PRIVATE_RELATIONSHIPS', $setting);
                $reader = new TreeReader($this->role('member'));
                $data = $reader->read('I_NAME', null, 1, 2026);
                $json = json_encode($data, JSON_THROW_ON_ERROR);
                self::assertStringNotContainsString('I_LINK', $json); // Its FAMC is confidential.
                self::assertStringNotContainsString('Hidden', $json);
                self::assertStringNotContainsString('I_CONF', $json);
            }
        } finally {
            $tree->setPreference('SHOW_PRIVATE_RELATIONSHIPS', $original);
        }
    }

    public function testPrivateChildrenFollowCorePreferenceWithoutIdentifiersOrFacts(): void
    {
        $tree = $GLOBALS['cft_tree'];
        $original = $tree->getPreference('SHOW_PRIVATE_RELATIONSHIPS');
        try {
            foreach (['0', '1'] as $setting) {
                $tree->setPreference('SHOW_PRIVATE_RELATIONSHIPS', $setting);
                foreach (['guest', 'member', 'manager', 'admin'] as $role) {
                    $reader = new TreeReader($this->role($role));
                    $data = $reader->read('I_PRIV_PARENT_M', null, 2, 2026);
                    $private = array_filter($data->people, static fn (array $p): bool => $p['private'] ?? false);
                    $expected = $role === 'guest' && $setting === '1' ? 1 : 0;
                    self::assertCount($expected, $private, $role . '/' . $setting);
                    self::assertSame($role !== 'guest', isset($data->people['I_PRIVATE']));
                    if ($role === 'guest') {
                        self::assertStringNotContainsString('I_PRIVATE', json_encode($data));
                        self::assertStringNotContainsString('1985', json_encode($data));
                    }
                    foreach ($private as $id => $child) {
                        self::assertStringStartsWith('private-', $id);
                        self::assertSame('', $child['name']);
                        self::assertSame(['', '', [], ''], $child['name_parts']);
                        self::assertSame('U', $child['sex']);
                        self::assertNull($child['birth']);
                        self::assertNull($child['death']);
                        self::assertSame([], $child['life_events']);
                        self::assertSame([], $child['marriages']);
                        self::assertFalse($child['has_biological_descendants']);
                    }
                    if ($expected === 1) {
                        $other = $reader->read('I_PRIV_PARENT_M', null, 2, 2026);
                        self::assertNotEquals(array_keys($private), array_keys(array_filter($other->people,
                            static fn (array $p): bool => $p['private'] ?? false)));
                    }
                }
            }
        } finally {
            $tree->setPreference('SHOW_PRIVATE_RELATIONSHIPS', $original);
        }
        $reader = new TreeReader($this->role('guest'));
        $parents = (new FamilyReader($this->role('guest')))->parents(
            Registry::individualFactory()->make('I_EVENT', $tree));
        self::assertSame(['', ''], $parents['selected']);
    }

    public function testExplicitChildLinkRestrictionDoesNotCreateAnAnonymousGlyph(): void
    {
        $tree = $GLOBALS['cft_tree'];
        $preference = $tree->getPreference('SHOW_PRIVATE_RELATIONSHIPS');
        $pdo = class_exists(Fisharebest\Webtrees\Schema\WebtreesSchema::class)
            ? Fisharebest\Webtrees\DB::connection()->pdo() : Fisharebest\Webtrees\DB::connection()->getPdo();
        $select = $pdo->prepare('SELECT f_gedcom FROM wt_families WHERE f_id=? AND f_file=?');
        $select->execute(['F_PRIVATE_CHILDREN', $tree->id()]);
        $gedcom = $select->fetchColumn();
        $update = $pdo->prepare('UPDATE wt_families SET f_gedcom=? WHERE f_id=? AND f_file=?');
        try {
            $tree->setPreference('SHOW_PRIVATE_RELATIONSHIPS', '1');
            $update->execute([str_replace('1 CHIL @I_PRIVATE@',
                "1 CHIL @I_PRIVATE@\n2 RESN confidential", $gedcom), 'F_PRIVATE_CHILDREN', $tree->id()]);
            $data = (new TreeReader($this->role('guest')))->read('I_PRIV_PARENT_M', null, 2, 2026);
            self::assertSame([], array_filter($data->people, static fn (array $p): bool => $p['private'] ?? false));
        } finally {
            $update->execute([$gedcom, 'F_PRIVATE_CHILDREN', $tree->id()]);
            $tree->setPreference('SHOW_PRIVATE_RELATIONSHIPS', $preference);
            Registry::cache(new CacheFactory());
        }
    }

    public function testFamilyStructureDoesNotUnlockFactsOrPoisonTheCoreCache(): void
    {
        $visibility = $this->role('guest');
        $family = Registry::familyFactory()->make('F_PRIVATE_CHILDREN', $GLOBALS['cft_tree']);
        $cache = Registry::cache();
        self::assertFalse($family->canShow());
        self::assertTrue($visibility->familyLinks($family));
        self::assertCount(2, $visibility->familyLinkFacts($family, ['HUSB', 'WIFE']));
        self::assertSame($cache, Registry::cache());
        self::assertFalse($family->canShow());
        self::assertSame([], $visibility->facts($family, ['MARR']));
        self::assertSame([], $visibility->familyLinkFacts($family, ['MARR']));
        self::assertFalse($visibility->familyLinks(Registry::familyFactory()->make('F_FAM_PRIVATE', $GLOBALS['cft_tree'])));
    }

    public function testDirectJsonRequestsRecheckRootsParametersAndModuleAccess(): void
    {
        $handler = new ReaderRequest(new TreeReader($this->role('guest')));
        $query = fn (array $q) => $handler->handle((new ServerRequest('GET', '/test-reader'))->withQueryParams($q));
        self::assertSame(200, $query(['xref' => 'I_MULTI'])->getStatusCode());
        foreach ([['xref' => 'I_CONF'], ['xref' => 'I_ABSENT'],
            ['xref' => 'I_MULTI', 'family' => 'F_PRIVATE'],
            ['xref' => 'I_MULTI', 'family' => 'F_SHARED']] as $q) {
            $response = $query($q);
            self::assertSame(404, $response->getStatusCode());
            self::assertStringNotContainsString($q['family'] ?? $q['xref'], (string) $response->getBody());
            self::assertSame('private, no-store', $response->getHeaderLine('Cache-Control'));
        }
        foreach ([['xref' => ['I_MULTI']],
            ['xref' => 'I_MULTI', 'generations' => (string) (GenerationLimits::MAX + 1)],
            ['xref' => 'I_MULTI', 'family' => []]] as $q) {
            self::assertSame(400, $query($q)->getStatusCode());
        }
        $GLOBALS['cft_module']->setEnabled(false);
        self::assertSame(404, $query(['xref' => 'I_MULTI'])->getStatusCode());
    }

    public function testGenerationBoundsCannotBeBypassedByCallingReaderDirectly(): void
    {
        $reader = new TreeReader($this->role('admin'));
        $this->expectException(InvalidArgumentException::class);
        $reader->read('I_ROOT', null, GenerationLimits::MAX + 1);
    }
}
