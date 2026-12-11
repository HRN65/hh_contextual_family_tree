<?php

declare(strict_types=1);

use Fisharebest\Webtrees\Factories\CacheFactory;
use Fisharebest\Webtrees\Registry;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\FamilyReader;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\PersonReader;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\TreeReader;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http\PeopleMapRequest;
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
        self::assertSame(['F_MULTI1', 'F_MULTI2', 'F_MULTI3'], array_column($own->choices, 'xref'));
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
        self::assertCount(1, $reader->warnings);
        $partial = Registry::individualFactory()->make('I_FATHER_ONLY', $visibility->tree);
        self::assertSame(['I_ANUL', ''], $reader->parents($partial)['selected']);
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

    public function testDirectJsonRequestsRecheckRootsParametersAndModuleAccess(): void
    {
        $handler = new PeopleMapRequest(new TreeReader($this->role('guest')));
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
        foreach ([['xref' => ['I_MULTI']], ['xref' => 'I_MULTI', 'generations' => '7'],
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
        $reader->read('I_ROOT', null, 7);
    }
}
