<?php

declare(strict_types=1);

use Fisharebest\Webtrees\Auth;
use Fisharebest\Webtrees\Contracts\UserInterface;
use Fisharebest\Webtrees\Http\Middleware\LoadRoutes;
use Fisharebest\Webtrees\Module\ModuleThemeInterface;
use Fisharebest\Webtrees\Module\WebtreesTheme;
use Fisharebest\Webtrees\Services\ModuleService;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Fisharebest\Webtrees\Factories\CacheFactory;
use Fisharebest\Webtrees\Registry;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\ChartDetails;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\FamilyReader;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\TreeReader;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Privacy\VisibilityPolicy;
use PHPUnit\Framework\TestCase;

final class ChildLinkageStatusTest extends TestCase
{
    protected function setUp(): void
    {
        $this->policy('admin');
        $GLOBALS['cft_module']->setEnabled(true);
        $request = new ServerRequest('GET', 'http://localhost/index.php');
        $request = $request->withAttribute('base_url', 'http://localhost')->withAttribute('client-ip', '127.0.0.1');
        Registry::container()->set(ServerRequestInterface::class, $request);
        Registry::container()->get(LoadRoutes::class)->process($request, new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Response();
            }
        });
        $theme = new WebtreesTheme();
        $theme->setName('webtrees');
        Registry::container()->set(ModuleThemeInterface::class, $theme);
        Registry::container()->get(ModuleService::class)->bootModules($theme);
        if (Registry::individualFactory()->make('I_STAT_F', $GLOBALS['cft_tree']) !== null) {
            return;
        }
        $records = [];
        foreach (['F' => 'M', 'M' => 'F', 'AF' => 'M', 'AM' => 'F'] as $id => $sex) {
            $family = strlen($id) === 1 ? 'F_STAT' : 'F_STAT_ALT';
            $records[] = "0 @I_STAT_$id@ INDI\n1 NAME Parent /Status $id/\n1 SEX $sex"
                . "\n1 BIRT\n2 DATE 1800\n1 DEAT\n2 DATE 1870\n1 FAMS @$family@";
        }
        foreach (['D' => "2 STAT disproven", 'C' => "2 STAT CHALLENGED", 'P' => "2 STAT proven",
            'N' => '', 'H' => "2 STAT disproven\n2 RESN confidential",
            'A' => "2 PEDI adopted\n2 STAT proven", 'ALT' => "2 STAT disproven"] as $id => $status) {
            $extra = match ($id) {
                'ALT' => "\n1 FAMC @F_STAT_ALT@\n2 PEDI birth\n2 STAT proven",
                'D' => "\n1 FAMC @F_STAT@", // A duplicate without STAT must not undo the rejection.
                default => '',
            };
            $records[] = "0 @I_STAT_$id@ INDI\n1 NAME Child /Status $id/\n1 BIRT\n2 DATE 1840"
                . "\n1 DEAT\n2 DATE 1900\n1 FAMC @F_STAT@" . ($status === '' ? '' : "\n$status") . $extra;
        }
        $records[] = "0 @F_STAT@ FAM\n1 HUSB @I_STAT_F@\n1 WIFE @I_STAT_M@"
            . implode('', array_map(static fn (string $id): string => "\n1 CHIL @I_STAT_$id@",
                ['D', 'C', 'P', 'N', 'H', 'A', 'ALT']));
        $records[] = "0 @F_STAT_ALT@ FAM\n1 HUSB @I_STAT_AF@\n1 WIFE @I_STAT_AM@\n1 CHIL @I_STAT_ALT@";
        foreach ($records as $record) {
            $GLOBALS['cft_importer']->importRecord($record, $GLOBALS['cft_tree'], false);
        }
        Registry::cache(new CacheFactory());
    }

    private function policy(string $role): VisibilityPolicy
    {
        $_SESSION = $role === 'guest' ? [] : ['wt_user' => $GLOBALS['cft_' . $role]->id()];
        Registry::cache(new CacheFactory());
        Registry::container()->set(UserInterface::class, Auth::user());
        return new VisibilityPolicy($GLOBALS['cft_tree'], $GLOBALS['cft_module']);
    }

    public function testDisprovenLinksAffectParentsChildrenRootAndMapConsistently(): void
    {
        $policy = $this->policy('admin');
        $reader = new FamilyReader($policy);
        $tree = $GLOBALS['cft_tree'];
        $child = Registry::individualFactory()->make('I_STAT_D', $tree);
        self::assertSame([], $reader->biologicalFamilies($child));
        self::assertSame(['', ''], $reader->parents($child)['selected']);
        self::assertNotNull($reader->missingParentsWarning($child));
        $selection = (new TreeReader($policy))->rootFamilies('I_STAT_D');
        self::assertNull($selection->selected);
        self::assertSame($reader->missingParentsWarning($child), $selection->message);
        $map = (new TreeReader($policy))->read('I_STAT_F');
        self::assertArrayNotHasKey('I_STAT_D', $map->people);
        self::assertArrayHasKey('I_STAT_C', $map->people);
        self::assertArrayHasKey('I_STAT_P', $map->people);
        self::assertArrayHasKey('I_STAT_N', $map->people);
        self::assertArrayNotHasKey('I_STAT_A', $map->people);
        self::assertNotEmpty($map->warnings);
        $alternative = Registry::individualFactory()->make('I_STAT_ALT', $tree);
        self::assertSame(['I_STAT_AF', 'I_STAT_AM'], $reader->parents($alternative)['selected']);
        self::assertNull($reader->missingParentsWarning($alternative));
    }

    public function testChallengedLinkGetsPopupNoticeButRemainsBiological(): void
    {
        $policy = $this->policy('admin');
        $map = (new TreeReader($policy))->read('I_STAT_F');
        $details = (new ChartDetails($policy))->read($map);
        $persons = (array) $details['persons'];
        self::assertSame(['I_STAT_F', 'I_STAT_M'], $map->people['I_STAT_C']['biological_parent_pairs'][0]);
        self::assertCount(1, $persons['I_STAT_C']['notices']);
        self::assertStringContainsString('F_STAT', $persons['I_STAT_C']['notices'][0]);
        self::assertSame([], $persons['I_STAT_P']['notices']);
        self::assertSame([], $persons['I_STAT_N']['notices']);
    }

    public function testHiddenLinkNeverLeaksItsStatusOrBecomesAnInferredBirthLink(): void
    {
        foreach (['admin', 'guest'] as $role) {
            $policy = $this->policy($role);
            $reader = new FamilyReader($policy);
            $child = Registry::individualFactory()->make('I_STAT_H', $GLOBALS['cft_tree']);
            self::assertNotNull($child);
            self::assertTrue($child->canShow());
            self::assertSame([], $reader->biologicalFamilies($child));
            self::assertSame($role === 'admin', $reader->missingParentsWarning($child) !== null);
            self::assertCount($role === 'admin' ? 1 : 0, $reader->parentNotices($child));
        }
    }
}
