<?php

declare(strict_types=1);

use Fisharebest\Webtrees\Auth;
use Fisharebest\Webtrees\Contracts\UserInterface;
use Fisharebest\Webtrees\Factories\CacheFactory;
use Fisharebest\Webtrees\Http\Middleware\LoadRoutes;
use Fisharebest\Webtrees\Module\ModuleThemeInterface;
use Fisharebest\Webtrees\Module\WebtreesTheme;
use Fisharebest\Webtrees\Registry;
use Fisharebest\Webtrees\Services\ModuleService;
use Fisharebest\Webtrees\Tree;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http\ChartPage;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Settings\ChartSettings;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

use Fisharebest\Webtrees\Fact;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\Places\EventPlaces;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\Places\PlaceFormatter;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Privacy\VisibilityPolicy;

final class PlaceDisplayTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = ['wt_user' => $GLOBALS['cft_admin']->id()];
        Registry::cache(new CacheFactory());
        $GLOBALS['cft_module']->setEnabled(true);
        $request = (new ServerRequest('GET', 'http://localhost/index.php'))
            ->withAttribute('base_url', 'http://localhost')->withAttribute('tree', $GLOBALS['cft_tree'])
            ->withAttribute('user', Auth::user())->withAttribute('xref', 'I_MULTI')
            ->withAttribute('client-ip', '127.0.0.1');
        Registry::container()->set(ServerRequestInterface::class, $request);
        Registry::container()->set(UserInterface::class, Auth::user());
        Registry::container()->set(Tree::class, $GLOBALS['cft_tree']);
        $theme = new WebtreesTheme();
        $theme->setName('webtrees');
        Registry::container()->set(ModuleThemeInterface::class, $theme);
        Registry::container()->get(LoadRoutes::class)->process($request, new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Response();
            }
        });
        Registry::container()->get(ModuleService::class)->bootModules($theme);
        $map = Registry::routeFactory()->routeMap();
        $route = method_exists($map, 'getRoute') ? $map->getRoute(ChartPage::class) : $map->get(ChartPage::class);
        $request = $request->withAttribute('route', $route);
        Registry::container()->set(ServerRequestInterface::class, $request);
    }



    private function places(string $gedcom, array $options): array
    {
        $person = Registry::individualFactory()->make('I_SAFE', $GLOBALS['cft_tree']);
        $fact = new Fact($gedcom, $person, sha1($gedcom));
        return (new EventPlaces(new VisibilityPolicy($GLOBALS['cft_tree'], $GLOBALS['cft_module']), $options))
            ->read($fact);
    }

    public function testFormatsAndPersonalOptions(): void
    {
        $name = 'Berlin, Brandenburg, Deutschland';
        foreach ([0 => $name, 5 => 'Berlin', 10 => 'Berlin, Deutschland', 20 => 'Berlin, DE',
            30 => 'Berlin, DEU'] as $format => $expected) {
            self::assertSame($expected, PlaceFormatter::format($name, $format));
        }
        self::assertSame('Village, Historical Empire', PlaceFormatter::format('Village, Historical Empire', 20));
        self::assertSame('Berlin, Germany', PlaceFormatter::format('Berlin, DEU', 10));
        $request = Registry::container()->get(ServerRequestInterface::class);
        $html = (string) $GLOBALS['cft_module']->getAdminAction($request)->getBody();
        self::assertStringContainsString('options[place_format]', $html);
        self::assertStringContainsString('options[place_loc_current]', $html);
        $settings = new ChartSettings($GLOBALS['cft_module']);
        $settings->saveDefaults(['place_format' => 20]);
        $settings->saveUser(['place_format' => 30, 'place_loc_current' => true]);
        self::assertSame(30, $settings->effective()['place_format']);
        self::assertTrue($settings->effective()['place_loc_current']);
        $settings->resetUser();
        self::assertSame(20, $settings->effective()['place_format']);
        self::assertSame(-1, ChartSettings::normalize(['place_format' => 'banana'])['place_format']);
        self::assertTrue(ChartSettings::normalize(['place_plac' => false])['place_plac']);
        $settings->saveDefaults([]);
    }

    private function importLocations(): void
    {
        if (Registry::locationFactory()->make('L_CFT', $GLOBALS['cft_tree']) !== null) {
            return;
        }
        foreach ([
            "0 @L_CFT@ _LOC\n1 NAME Oldtown\n2 DATE TO 1900\n1 NAME Newtown\n2 DATE FROM 1901"
                . "\n1 _LOC @L_OLD@\n2 DATE TO 1900\n1 _LOC @L_NEW@\n2 DATE FROM 1901",
            "0 @L_OLD@ _LOC\n1 NAME Old Country", "0 @L_NEW@ _LOC\n1 NAME New Country",
            "0 @L_PRIVATE@ _LOC\n1 NAME Hidden Root\n1 RESN confidential",
            "0 @L_NAME@ _LOC\n1 NAME Hidden Name\n2 RESN confidential",
            "0 @L_PARENT@ _LOC\n1 NAME Public Prefix\n1 _LOC @L_PRIVATE@",
            "0 @L_LINK@ _LOC\n1 NAME Public Link\n1 _LOC @L_NEW@\n2 RESN confidential",
            "0 @L_CYCLE@ _LOC\n1 NAME Cycle\n1 _LOC @L_CYCLE@",
        ] as $record) {
            $GLOBALS['cft_importer']->importRecord($record, $GLOBALS['cft_tree'], false);
        }
        Registry::cache(new CacheFactory());
    }

    public function testHistoricalCurrentAndCombinedSources(): void
    {
        $this->importLocations();
        $options = ['place_plac' => true, 'place_loc_historical' => true, 'place_loc_current' => true];
        $places = $this->places("1 BIRT\n2 DATE 1850\n2 PLAC Oldtown, Old Country\n3 _LOC @L_CFT@", $options);
        self::assertSame(['Oldtown, Old Country', 'Newtown, New Country'], array_column($places, 'full_name'));
        self::assertStringContainsString('L_CFT', $places[1]['url']);
        $options['place_plac'] = false;
        $places = $this->places("1 DEAT\n2 DATE 1850\n2 _LOC @L_CFT@", $options);
        self::assertSame(['Oldtown, Old Country', 'Newtown, New Country'], array_column($places, 'label'));
        $options['place_loc_current'] = false;
        self::assertSame([], $this->places("1 DEAT\n2 _LOC @L_CFT@", $options));
        self::assertSame([], $this->places("1 DEAT\n2 DATE BET 1899 AND 1902\n2 _LOC @L_CFT@", $options));
    }

    public function testRepeatedSharedPlacesReuseQueriesButKeepHistoricalDates(): void
    {
        $this->importLocations();
        $resolver = new \Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\Places\SharedPlaceResolver(
            new VisibilityPolicy($GLOBALS['cft_tree'], $GLOBALS['cft_module']));
        $connection = \Fisharebest\Webtrees\DB::connection();
        if (method_exists($connection, 'setStatementLogger')) {
            $previous = $connection->statementLogger();
            $logger = new class implements \Fisharebest\Database\StatementLoggerInterface {
                public int $count = 0;
                public function log(string $sql, array $bindings, float $duration,
                    \Fisharebest\Database\Exceptions\QueryException|null $error): void
                {
                    ++$this->count;
                }
            };
            $connection->setStatementLogger($logger);
            $count = fn (): int => $logger->count;
            $restore = fn () => $connection->setStatementLogger($previous);
        } else {
            $previous = $connection->logging();
            $connection->enableQueryLog();
            $before = count($connection->getQueryLog());
            $count = fn (): int => count($connection->getQueryLog()) - $before;
            $restore = function () use ($connection, $previous): void {
                if (!$previous) {
                    $connection->disableQueryLog();
                    $connection->flushQueryLog();
                }
            };
        }
        $cache = Registry::cache();
        try {
            self::assertSame('Oldtown, Old Country', $resolver->resolve('L_CFT', '1850')['label']);
            self::assertSame('Newtown, New Country', $resolver->resolve('L_CFT', '2020')['label']);
            $initial = $count();
            self::assertGreaterThan(0, $initial);
            for ($i = 0; $i < 3; ++$i) {
                self::assertSame('Oldtown, Old Country', $resolver->resolve('L_CFT', '1850')['label']);
                self::assertSame('Newtown, New Country', $resolver->resolve('L_CFT', '2020')['label']);
            }
            self::assertSame($initial, $count(), 'Repeated place/date resolution must not repeat SQL queries.');
            self::assertSame($cache, Registry::cache());
        } finally {
            $restore();
        }
    }

    public function testSharedPlaceCacheCannotReuseAdministratorVisibilityForGuest(): void
    {
        $this->importLocations();
        $resolver = new \Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\Places\SharedPlaceResolver(
            new VisibilityPolicy($GLOBALS['cft_tree'], $GLOBALS['cft_module']));
        self::assertSame('Hidden Root', $resolver->resolve('L_PRIVATE', '1850')['label']);
        self::assertSame('Public Prefix, Hidden Root', $resolver->resolve('L_PARENT', '1850')['label']);
        $_SESSION = [];
        Registry::cache(new CacheFactory());
        $guestCache = Registry::cache();
        self::assertNull($resolver->resolve('L_PRIVATE', '1850'));
        self::assertSame('Public Prefix', $resolver->resolve('L_PARENT', '1850')['label']);
        self::assertSame($guestCache, Registry::cache());
    }

    public function testLocationPrivacyAndCacheIsolation(): void
    {
        $this->importLocations();
        $_SESSION = [];
        Registry::cache(new CacheFactory());
        $cache = Registry::cache();
        // An installed extension may deliberately ignore privacy; the resolver must use core objects.
        $factory = Registry::locationFactory();
        Registry::locationFactory(new class extends Fisharebest\Webtrees\Factories\LocationFactory {
            public function new(string $xref, string $gedcom, ?string $pending,
                Fisharebest\Webtrees\Tree $tree): Fisharebest\Webtrees\Location
            {
                return new class($xref, $gedcom, $pending, $tree) extends Fisharebest\Webtrees\Location {
                    public function canShow($access_level = null): bool { return true; }
                };
            }
        });
        try {
            $options = ['place_plac' => false, 'place_loc_current' => true];
            $installed = Registry::locationFactory();
            foreach (['L_PRIVATE', 'L_NAME', 'L_CYCLE'] as $xref) {
                self::assertSame([], $this->places("1 BIRT\n2 _LOC @$xref@", $options));
                self::assertSame($installed, Registry::locationFactory());
            }
            self::assertSame('Public Prefix', $this->places("1 BIRT\n2 _LOC @L_PARENT@", $options)[0]['label']);
            self::assertSame('Public Link', $this->places("1 BIRT\n2 _LOC @L_LINK@", $options)[0]['label']);
            self::assertSame([], $this->places("1 BIRT\n2 PLAC Public\n3 _LOC @L_NEW@\n4 RESN confidential", $options));
            self::assertSame($cache, Registry::cache());
        } finally {
            Registry::locationFactory($factory);
        }
    }

}
