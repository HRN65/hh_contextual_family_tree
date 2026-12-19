<?php

declare(strict_types=1);

use Fisharebest\Webtrees\Factories\CacheFactory;
use Fisharebest\Webtrees\Registry;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\FamilyReader;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\TreeReader;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Privacy\VisibilityPolicy;
use PHPUnit\Framework\TestCase;

final class ParentSelectionTest extends TestCase
{
    private function fixture(bool $stepFirst): VisibilityPolicy
    {
        $_SESSION = [];
        Registry::cache(new CacheFactory());
        $GLOBALS['cft_module']->setEnabled(true);
        $id = $stepFirst ? 'SF' : 'SL';
        $policy = new VisibilityPolicy($GLOBALS['cft_tree'], $GLOBALS['cft_module']);
        if (Registry::individualFactory()->make("I_{$id}_ROOT", $policy->tree) !== null) {
            return $policy;
        }
        $motherFamilies = $stepFirst ? ['STEP', 'BIO'] : ['BIO', 'STEP'];
        $records = [];
        foreach (['FATHER' => ['BIO'], 'MOTHER' => $motherFamilies, 'STEP' => ['STEP'],
            'OTHER_F' => ['ALT'], 'OTHER_M' => ['ALT']] as $role => $families) {
            $records[] = "0 @I_{$id}_{$role}@ INDI\n1 NAME Parent /{$role}/\n1 BIRT\n2 DATE 1800"
                . implode('', array_map(static fn (string $family): string => "\n1 FAMS @F_{$id}_{$family}@", $families));
        }
        // The root has exactly one FAMC. Its mother's other union is only a step family.
        $records[] = "0 @I_{$id}_ROOT@ INDI\n1 NAME Root /OnlyOneLink/\n1 BIRT\n2 DATE 1840\n1 FAMC @F_{$id}_BIO@";
        $records[] = "0 @I_{$id}_AMBIG@ INDI\n1 NAME Sibling /MultipleLinks/\n1 BIRT\n2 DATE 1842"
            . "\n1 FAMC @F_{$id}_BIO@\n1 FAMC @F_{$id}_ALT@";
        $records[] = "0 @I_{$id}_ADOPTED@ INDI\n1 NAME Child /AdoptedLink/\n1 BIRT\n2 DATE 1844"
            . "\n1 FAMC @F_{$id}_STEP@\n2 PEDI adopted\n1 FAMC @F_{$id}_BIO@";
        $records[] = "0 @I_{$id}_NAME_PRIVATE@ INDI\n1 NAME Hidden /NeverPublish/\n2 RESN confidential"
            . "\n1 BIRT\n2 DATE 1846\n1 FAMC @F_{$id}_BIO@\n1 FAMC @F_{$id}_ALT@";
        $records[] = "0 @F_{$id}_BIO@ FAM\n1 HUSB @I_{$id}_FATHER@\n1 WIFE @I_{$id}_MOTHER@"
            . "\n1 CHIL @I_{$id}_ROOT@\n1 CHIL @I_{$id}_AMBIG@\n1 CHIL @I_{$id}_ADOPTED@\n1 CHIL @I_{$id}_NAME_PRIVATE@";
        $records[] = "0 @F_{$id}_STEP@ FAM\n1 HUSB @I_{$id}_STEP@\n1 WIFE @I_{$id}_MOTHER@\n1 CHIL @I_{$id}_ADOPTED@";
        $records[] = "0 @F_{$id}_ALT@ FAM\n1 HUSB @I_{$id}_OTHER_F@\n1 WIFE @I_{$id}_OTHER_M@"
            . "\n1 CHIL @I_{$id}_AMBIG@\n1 CHIL @I_{$id}_NAME_PRIVATE@";
        foreach ($records as $record) {
            $GLOBALS['cft_importer']->importRecord($record, $GLOBALS['cft_tree'], false);
        }
        Registry::cache(new CacheFactory());
        return $policy;
    }

    public function testBiologicalOriginWinsOverMothersStepUnionInEitherOrder(): void
    {
        foreach ([true, false] as $stepFirst) {
            $policy = $this->fixture($stepFirst);
            $id = $stepFirst ? 'SF' : 'SL';
            $reader = new FamilyReader($policy);
            $root = Registry::individualFactory()->make("I_{$id}_ROOT", $policy->tree);
            self::assertSame(["I_{$id}_FATHER", "I_{$id}_MOTHER"], $reader->parents($root)['selected']);
            self::assertSame([], $reader->warnings);
            $selection = (new TreeReader($policy))->rootFamilies($root->xref());
            self::assertSame("F_{$id}_BIO", $selection->selected);
            self::assertSame($root->xref(), $selection->focus);
            $adopted = Registry::individualFactory()->make("I_{$id}_ADOPTED", $policy->tree);
            self::assertSame(["I_{$id}_FATHER", "I_{$id}_MOTHER"], $reader->parents($adopted)['selected']);
        }
    }

    public function testAggregatedWarningNamesTheAffectedRelativeNotTheRoot(): void
    {
        $policy = $this->fixture(true);
        $reader = new FamilyReader($policy);
        $sibling = Registry::individualFactory()->make('I_SF_AMBIG', $policy->tree);
        $reader->parents($sibling);
        $warnings = $reader->warningsForAncestry([$sibling->xref()]);
        self::assertCount(1, $warnings);
        self::assertStringContainsString('Sibling MultipleLinks', $warnings[0]);
        self::assertStringNotContainsString('Root OnlyOneLink', $warnings[0]);
        self::assertStringNotContainsString('biological', $warnings[0]);
        self::assertStringNotContainsString('visible', $warnings[0]);
        self::assertSame([], $reader->warningsForAncestry(['I_SF_ROOT']));
        $map = (new TreeReader($policy))->read('I_SF_ROOT', null, 2, 2026);
        self::assertSame('F_SF_BIO', $map->selection->selected);
        self::assertNotContains($warnings[0], $map->warnings);
    }

    public function testWarningDoesNotDiscloseARestrictedName(): void
    {
        $policy = $this->fixture(true);
        $person = Registry::individualFactory()->make('I_SF_NAME_PRIVATE', $policy->tree);
        $reader = new FamilyReader($policy);
        $reader->parents($person);
        $warnings = $reader->warningsForAncestry([$person->xref()]);
        self::assertCount(1, $warnings);
        self::assertStringContainsString('a person in the chart', $warnings[0]);
        self::assertStringNotContainsString('Hidden', $warnings[0]);
        self::assertStringNotContainsString('NeverPublish', $warnings[0]);
    }
}
