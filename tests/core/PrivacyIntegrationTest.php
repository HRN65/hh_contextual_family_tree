<?php

declare(strict_types=1);

use Fisharebest\Webtrees\DB;
use Fisharebest\Webtrees\Factories\CacheFactory;
use Fisharebest\Webtrees\Registry;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\FamilyReader;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\PersonReader;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Privacy\VisibilityPolicy;
use PHPUnit\Framework\TestCase;

final class PrivacyIntegrationTest extends TestCase
{
    public function testAssistantRestrictionsAndTheirRemovalAreRespectedOnReload(): void
    {
        $_SESSION = ['wt_user' => $GLOBALS['cft_admin']->id()];
        $tree = $GLOBALS['cft_tree'];
        $pdo = class_exists(Fisharebest\Webtrees\Schema\WebtreesSchema::class)
            ? DB::connection()->pdo() : DB::connection()->getPdo();
        $update = $pdo->prepare('UPDATE wt_individuals SET i_gedcom=? WHERE i_id=? AND i_file=?');
        $cases = ['CHR' => "1 CHR\n2 DATE 1801",
            'DEAT' => "1 BIRT\n2 DATE 1800\n1 DEAT\n2 DATE 1860\n2 AGE 60y",
            'OCCU' => "1 OCCU Example\n2 DATE 1840"];
        foreach ($cases as $tag => $facts) {
            $id = 'I27_' . $tag;
            $gedcom = "0 @$id@ INDI\n1 NAME Visible /Example/\n1 RESN none\n" . $facts;
            $GLOBALS['cft_importer']->importRecord($gedcom, $tree, false);
            foreach ([false, true, false] as $protected) {
                // The assistant changes this ordinary GEDCOM restriction after admin confirmation.
                $update->execute([$gedcom . ($protected ? "\n2 RESN CONFIDENTIAL" : ''), $id, $tree->id()]);
                $_SESSION = ['wt_user' => $GLOBALS['cft_member']->id()];
                Registry::cache(new CacheFactory());
                $visibility = new VisibilityPolicy($tree, $GLOBALS['cft_module']);
                $reader = new PersonReader($visibility, new FamilyReader($visibility));
                $data = $reader->read(Registry::individualFactory()->make($id, $tree));
                if ($tag === 'CHR') {
                    self::assertSame($protected ? null : 'CHR', $data['birth_fallback']);
                    self::assertSame($protected ? null : 1801, $data['birth']?->year);
                } elseif ($tag === 'DEAT') {
                    self::assertSame($protected ? 'Y' : 'N', $data['alive']);
                    self::assertSame($protected ? null : 1860, $data['death']?->year);
                    self::assertSame($protected ? null : '60y', $data['death_age'] ?? null);
                } else {
                    self::assertCount($protected ? 0 : 1, $data['life_events']);
                }
            }
        }
    }

    public function testPrivacyNoticesFollowTheOptionalLegalNoticeContract(): void
    {
        $notices = $GLOBALS['cft_module']->privacyNotices();
        self::assertCount(1, $notices['third_party_services']);
        self::assertSame('gov', $notices['third_party_services'][0]['service_id']);
        self::assertSame('GOV', $notices['third_party_services'][0]['name']);
        self::assertSame('https://gov.genealogy.net/', $notices['third_party_services'][0]['url']);
        self::assertSame('https://www.compgen.de/datenschutzerklaerung/',
            $notices['third_party_services'][0]['privacy_url']);
        self::assertStringContainsString('If GOV place hierarchies are selected',
            $notices['third_party_services'][0]['description']);
        self::assertCount(1, $notices['personal_data']);
        self::assertSame('display-preferences', $notices['personal_data'][0]['category_id']);
        self::assertFalse($notices['personal_data'][0]['special_category']);
        self::assertNotEmpty($notices['personal_data'][0]['description']);
        self::assertCount(3, $notices['security_measures']);
        foreach ($notices['security_measures'] as $measure) {
            self::assertSame($measure, strip_tags($measure));
            self::assertNotSame('', trim($measure));
        }
    }
}
