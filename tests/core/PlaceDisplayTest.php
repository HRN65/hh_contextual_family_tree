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
        self::assertSame('DE', PlaceFormatter::format('Deutschland', 20));
        self::assertSame('DEU', PlaceFormatter::format('Deutschland', 30));
        self::assertSame('<Town>, DE', $this->places("1 BIRT\n2 PLAC <Town>, Deutschland",
            ['place_plac' => true, 'place_format' => 20])[0]['label']);
        self::assertSame('Village, Historical Empire', PlaceFormatter::format('Village, Historical Empire', 30));
        foreach ([20, 30] as $format) {
            self::assertNotEmpty($this->places("1 BIRT\n2 PLAC Berlin, Brandenburg, Deutschland",
                ['place_plac' => true, 'place_format' => $format])[0]['label']);
        }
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

    public function testLocalLanguageAndParallelAdministrativeParents(): void
    {
        $this->importLocations();
        $GLOBALS['cft_importer']->importRecord("0 @L_VARIANTS@ _LOC\n1 NAME Town\n2 LANG English"
            . "\n1 NAME Ort\n2 LANG German\n1 _LOC @L_OLD@\n2 TYPE POLI\n1 _LOC @L_NEW@\n2 TYPE POLI"
            . "\n1 _LOC @L_PRIVATE@\n2 TYPE RELI", $GLOBALS['cft_tree'], false);
        Registry::cache(new CacheFactory());
        $places = $this->places("1 BIRT\n2 DATE 1850\n2 _LOC @L_VARIANTS@",
            ['place_plac' => false, 'place_loc_historical' => true]);
        self::assertSame(['Town, Old Country', 'Town, New Country'], array_column($places, 'label'));
        $old = \Fisharebest\Webtrees\I18N::languageTag();
        try {
            $this->setLanguage('de');
            $places = $this->places("1 BIRT\n2 DATE 1850\n2 _LOC @L_VARIANTS@",
                ['place_plac' => false, 'place_loc_historical' => true]);
            self::assertSame(['Ort, Old Country', 'Ort, New Country'], array_column($places, 'label'));
        } finally {
            $this->setLanguage($old);
        }
    }

    private function setLanguage(string $tag): void
    {
        if (method_exists(\Fisharebest\Webtrees\I18N::class, 'locale')) {
            \Fisharebest\Webtrees\I18N::init($tag, true);
        } else {
            \Fisharebest\Webtrees\I18N::init($tag);
        }
    }

    public function testEquivalentAliasesShareOneHierarchyAndPreferTheUsersLanguage(): void
    {
        foreach ([
            "0 @L_ALIAS@ _LOC\n1 NAME Lysjanka\n1 NAME Lyssjanka\n1 NAME Lysjanka"
                . "\n1 NAME Лисянка\n2 LANG Ukrainian\n1 NAME HiddenAlias\n2 RESN confidential\n1 _LOC @L_ALIAS_COUNTRY@",
            "0 @L_ALIAS_COUNTRY@ _LOC\n1 NAME Ukraine\n1 NAME Ukraina\n1 NAME Україна\n2 LANG Ukrainian",
        ] as $record) {
            $GLOBALS['cft_importer']->importRecord($record, $GLOBALS['cft_tree'], false);
        }
        $_SESSION = [];
        Registry::cache(new CacheFactory());
        $previous = \Fisharebest\Webtrees\I18N::languageTag();
        $options = ['place_plac' => false, 'place_loc_historical' => true, 'place_loc_current' => true];
        try {
            foreach (['de' => 'Lysjanka / Lyssjanka, Ukraine / Ukraina', 'uk' => 'Лисянка, Україна'] as $lang => $name) {
                $this->setLanguage($lang);
                $places = $this->places("1 DEAT\n2 DATE 17 FEB 1944\n2 _LOC @L_ALIAS@", $options);
                self::assertCount(2, $places, 'One hierarchy per selected time reference, not one per name alias.');
                self::assertSame([$name, $name], array_column($places, 'label'));
                self::assertStringNotContainsString('HiddenAlias', json_encode($places));
            }
        } finally {
            $this->setLanguage($previous);
        }
    }

    public function testUnrestrictedNamesWinUnlessAnApplicableUserLanguageNameExists(): void
    {
        $GLOBALS['cft_importer']->importRecord("0 @L_NAME_PRIORITY@ _LOC\n1 NAME Unrestricted"
            . "\n1 NAME Dated neutral\n2 DATE TO 1950\n1 NAME Deutsch\n2 LANG German\n2 DATE FROM 1951",
            $GLOBALS['cft_tree'], false);
        Registry::cache(new CacheFactory());
        $previous = \Fisharebest\Webtrees\I18N::languageTag();
        $options = ['place_plac' => false, 'place_loc_historical' => true];
        try {
            $this->setLanguage('de');
            self::assertSame('Unrestricted', $this->places("1 DEAT\n2 DATE 1944\n2 _LOC @L_NAME_PRIORITY@", $options)[0]['label']);
            self::assertSame('Deutsch', $this->places("1 DEAT\n2 DATE 1957\n2 _LOC @L_NAME_PRIORITY@", $options)[0]['label']);
            $this->setLanguage('en-US');
            $places = $this->places("1 DEAT\n2 DATE BET 1940 AND 1960\n2 _LOC @L_NAME_PRIORITY@", $options);
            self::assertCount(1, $places, 'A change to an unselected name must not split an unchanged hierarchy.');
            self::assertSame('Unrestricted', $places[0]['label']);
        } finally {
            $this->setLanguage($previous);
        }
    }

    public function testPlaceValidityUsesTheCoreDateFormatForTheSelectedLanguage(): void
    {
        $previous = \Fisharebest\Webtrees\I18N::languageTag();
        try {
            foreach (['de', 'en-US'] as $language) {
                $this->setLanguage($language);
                $date = new \Fisharebest\Webtrees\Date('24 JUL 1957');
                $period = [$date->minimumJulianDay(), $date->maximumJulianDay()];
                $expected = html_entity_decode(strip_tags($date->display()), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $actual = \Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\Places\PlacePeriod::label($period);
                self::assertSame($expected, $actual);
                self::assertStringNotContainsString('1957-07-24', $actual);
            }
        } finally {
            $this->setLanguage($previous);
        }
    }

    public function testDeferredGovLookupRechecksAccessAndKeepsUnknownDatesExplicit(): void
    {
        $GLOBALS['cft_importer']->importRecord("0 @I_GOV@ INDI\n1 NAME Public /Test/\n1 BIRT\n2 DATE 1850"
            . "\n2 PLAC Recorded place\n3 _GOV GOV_TEST\n1 DEAT Y\n2 DATE 1900\n2 _GOV GOV_HIDDEN"
            . "\n2 RESN confidential\n1 BURI Y\n2 _GOV GOV_UNKNOWN", $GLOBALS['cft_tree'], false);
        $_SESSION = [];
        Registry::cache(new CacheFactory());
        $provider = new class implements \Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\Places\GovProvider {
            public array $calls = [];
            public function available(): bool { return true; }
            public function hierarchies(string $id, array $period): array
            {
                $this->calls[] = [$id, $period];
                return [['label' => '<Public GOV> & hierarchy', 'period' => $period, 'modified' => false]];
            }
        };
        $settings = new ChartSettings($GLOBALS['cft_module']);
        try {
            $settings->saveDefaults(['place_gov_historical' => true]);
            $handler = new \Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http\PlaceDetails(
                $GLOBALS['cft_module'], $provider);
            $request = Registry::container()->get(ServerRequestInterface::class)->withAttribute('xref', 'I_GOV');
            $response = $handler->handle($request);
            self::assertSame(200, $response->getStatusCode());
            self::assertSame('private, no-store', $response->getHeaderLine('Cache-Control'));
            $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
            self::assertCount(2, $data['places']);
            self::assertSame(['GOV_TEST'], array_column($provider->calls, 0));
            self::assertStringContainsString('Historical hierarchy could not be determined', json_encode($data));
            self::assertStringNotContainsString('GOV_HIDDEN', json_encode($data));
            self::assertSame(405, $handler->handle($request->withMethod('POST'))->getStatusCode());
            self::assertSame(404, $handler->handle($request->withAttribute('xref', 'I_CONF'))->getStatusCode());
            $GLOBALS['cft_module']->setEnabled(false);
            self::assertSame(404, $handler->handle($request)->getStatusCode());
            self::assertCount(1, $provider->calls);
        } finally {
            $GLOBALS['cft_module']->setEnabled(true);
            $settings->saveDefaults([]);
        }
    }

    public function testGovAbsenceAndPrivateIdentifiersDoNotTriggerLookup(): void
    {
        $this->importLocations();
        $_SESSION = [];
        Registry::cache(new CacheFactory());
        $provider = new class implements \Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\Places\GovProvider {
            public int $calls = 0;
            public function available(): bool { return true; }
            public function hierarchies(string $id, array $period): array { ++$this->calls; return []; }
        };
        $reader = new \Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\Places\GovPlaces(
            new VisibilityPolicy($GLOBALS['cft_tree'], $GLOBALS['cft_module']), $provider,
            ['place_gov_historical' => true, 'place_gov_current' => true]);
        $person = Registry::individualFactory()->make('I_SAFE', $GLOBALS['cft_tree']);
        foreach (["1 BIRT\n2 DATE 1850\n2 _GOV HIDDEN\n3 RESN confidential",
            "1 BIRT\n2 DATE 1850\n2 _LOC @L_PRIVATE@", "1 DEAT Y\n2 DATE 1900", '1 DEAT Y',
            "1 DEAT\n2 DATE 1900\n2 PLAC   "] as $gedcom) {
            self::assertSame([], $reader->read(new Fact($gedcom, $person, sha1($gedcom))));
            self::assertSame([], $this->places($gedcom,
                ['place_plac' => true, 'place_loc_historical' => true, 'place_loc_current' => true]));
        }
        self::assertSame(0, $provider->calls);
        foreach (["1 BIRT\n2 _GOV GOV_UNKNOWN", "1 DEAT\n2 DATE 1900\n2 PLAC Known place"] as $gedcom) {
            self::assertSame('unknown', $reader->read(new Fact($gedcom, $person, sha1($gedcom)))[0]['status']);
        }
        self::assertSame(1, $provider->calls); // The explicit GOV identifier still supports a current lookup.
        self::assertFalse((new \Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\Places\VestaGovProvider(
            $GLOBALS['cft_tree']))->available());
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
        self::assertSame(['Oldtown, Old Country', 'Oldtown, Old Country', 'Newtown, New Country'],
            array_column($places, 'full_name'));
        self::assertStringContainsString('Recorded PLAC', $places[0]['origins'][0]);
        self::assertStringContainsString('event date', $places[1]['origins'][0]);
        self::assertStringContainsString('today', $places[2]['origins'][0]);
        self::assertStringContainsString('L_CFT', $places[1]['url']);
        $options['place_plac'] = false;
        $places = $this->places("1 DEAT\n2 DATE 1850\n2 _LOC @L_CFT@", $options);
        self::assertSame(['Oldtown, Old Country', 'Newtown, New Country'], array_column($places, 'label'));
        $options['place_loc_current'] = false;
        self::assertSame('unknown', $this->places("1 DEAT\n2 _LOC @L_CFT@", $options)[0]['status']);
        $variants = $this->places("1 DEAT\n2 DATE BET 1899 AND 1902\n2 _LOC @L_CFT@", $options);
        self::assertSame(['Oldtown, Old Country', 'Newtown, New Country'], array_column($variants, 'label'));
        self::assertStringContainsString('1900', $variants[0]['validity']);
        self::assertStringContainsString('1901', $variants[1]['validity']);
        self::assertSame('unknown', $this->places("1 DEAT\n2 DATE BEF 1900\n2 _LOC @L_CFT@", $options)[0]['status']);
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
